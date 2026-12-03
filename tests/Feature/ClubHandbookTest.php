<?php

use App\Models\Club;
use App\Models\ClubHandbookVersion;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(LazilyRefreshDatabase::class);

test('a member sees the empty handbook and can open its editor', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();
    Member::factory()->for($club)->for($user)->create();

    $this->actingAs($user)->get(route('clubs.handbook.show', $club))
        ->assertSuccessful()
        ->assertSee(__('handbook.empty_title'))
        ->assertSee(route('clubs.handbook.edit', $club), false);

    $this->get(route('clubs.handbook.edit', $club))
        ->assertSuccessful()
        ->assertSee('name="handbook_markdown"', false)
        ->assertSee('name="handbook_version" value="0"', false);
});

test('a member can save markdown and see safe rendered content', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();
    Member::factory()->for($club)->for($user)->create();
    $markdown = "# Club rules\n\n**Welcome**\n\n[Unsafe](javascript:alert(1))\n\n<script>alert(1)</script>";

    $this->actingAs($user)->put(route('clubs.handbook.update', $club), [
        'handbook_markdown' => $markdown,
        'handbook_version' => 0,
    ])->assertRedirect(route('clubs.handbook.show', $club));

    expect($club->fresh()->handbook_markdown)->toBe($markdown);
    expect($club->handbookVersions()->sole()->markdown)->toBe($markdown)
        ->and($club->handbookVersions()->sole()->editor_id)->toBe($user->getKey());

    $this->get(route('clubs.handbook.show', $club))
        ->assertSuccessful()
        ->assertSee('<h1 id="club-rules">Club rules</h1>', false)
        ->assertSee('<strong>Welcome</strong>', false)
        ->assertDontSee('javascript:', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('handbook versions are created only when content changes', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();
    Member::factory()->for($club)->for($user)->create();

    foreach ([['# First', 0], ['# First', 1], ['# Second', 1]] as [$markdown, $version]) {
        $this->actingAs($user)->put(route('clubs.handbook.update', $club), [
            'handbook_markdown' => $markdown,
            'handbook_version' => $version,
        ])->assertRedirect();
    }

    expect($club->handbookVersions()->orderBy('version')->pluck('markdown')->all())
        ->toBe(['# First', '# Second']);
});

test('an omitted content field cannot clear the handbook', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create(['handbook_markdown' => '# Keep this']);
    Member::factory()->for($club)->for($user)->create();

    $this->actingAs($user)->from(route('clubs.handbook.edit', $club))
        ->put(route('clubs.handbook.update', $club), ['handbook_version' => 0])
        ->assertRedirect(route('clubs.handbook.edit', $club))
        ->assertSessionHasErrors('handbook_markdown');

    expect($club->fresh()->handbook_markdown)->toBe('# Keep this')
        ->and($club->handbookVersions()->count())->toBe(0);
});

test('a stale editor cannot replace a newer handbook version', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();
    Member::factory()->for($club)->for($user)->create();

    $this->actingAs($user)->put(route('clubs.handbook.update', $club), [
        'handbook_markdown' => '# First editor',
        'handbook_version' => 0,
    ])->assertRedirect();

    $this->followingRedirects()->from(route('clubs.handbook.edit', $club))
        ->put(route('clubs.handbook.update', $club), [
            'handbook_markdown' => '# Stale editor',
            'handbook_version' => 0,
        ])
        ->assertOk()
        ->assertSee(__('handbook.messages.conflict'))
        ->assertSee('# Stale editor');

    expect($club->fresh()->handbook_markdown)->toBe('# First editor')
        ->and($club->handbookVersions()->count())->toBe(1);
});

test('the first edit keeps a handbook that predates version history', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create(['handbook_markdown' => '# Existing']);
    Member::factory()->for($club)->for($user)->create();

    $this->actingAs($user)->put(route('clubs.handbook.update', $club), [
        'handbook_markdown' => '# Revised',
        'handbook_version' => 0,
    ])->assertRedirect();

    $versions = $club->handbookVersions()->orderBy('version')->get();

    expect($versions->pluck('markdown')->all())->toBe(['# Existing', '# Revised'])
        ->and($versions[0]->editor_id)->toBeNull()
        ->and($versions[0]->is_imported)->toBeTrue()
        ->and($versions[1]->editor_id)->toBe($user->getKey());
});

test('the backfill captures existing handbooks without duplicating versioned clubs', function () {
    $previousConnection = DB::getDefaultConnection();
    config()->set('database.connections.handbook_backfill_test', [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ]);
    $connection = DB::connection('handbook_backfill_test');
    $connection->getSchemaBuilder()->create('clubs', function (Blueprint $table): void {
        $table->id();
        $table->longText('handbook_markdown')->nullable();
    });
    $connection->getSchemaBuilder()->create('club_handbook_versions', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('club_id');
        $table->foreignId('editor_id')->nullable();
        $table->unsignedInteger('version');
        $table->longText('markdown')->nullable();
        $table->timestamps();
    });
    $connection->table('clubs')->insert([
        ['id' => 1, 'handbook_markdown' => '# Existing'],
        ['id' => 2, 'handbook_markdown' => null],
        ['id' => 3, 'handbook_markdown' => '# Already versioned'],
    ]);
    $connection->table('club_handbook_versions')->insert([
        'club_id' => 3,
        'version' => 1,
        'markdown' => '# Already versioned',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    try {
        DB::setDefaultConnection('handbook_backfill_test');
        $migration = include database_path('migrations/2026_11_26_124545_backfill_existing_club_handbook_versions.php');
        $migration->up();

        $versions = DB::table('club_handbook_versions')->orderBy('club_id')->get();

        expect($versions)->toHaveCount(2)
            ->and($versions[0]->club_id)->toBe(1)
            ->and($versions[0]->markdown)->toBe('# Existing')
            ->and($versions[0]->version)->toBe(1)
            ->and($versions[0]->is_imported)->toBe(1)
            ->and($versions[1]->club_id)->toBe(3)
            ->and($versions[1]->is_imported)->toBe(0);
    } finally {
        DB::setDefaultConnection($previousConnection);
        DB::purge('handbook_backfill_test');
    }
});

test('members can browse earlier versions within their club', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create(['handbook_markdown' => '# Current']);
    $otherClub = Club::factory()->create();
    Member::factory()->for($club)->for($user)->create();
    $version = ClubHandbookVersion::factory()->for($club)->for($user, 'editor')->create([
        'version' => 1,
        'markdown' => "# Earlier\n\n[Unsafe](javascript:alert(1))",
    ]);
    $otherVersion = ClubHandbookVersion::factory()->for($otherClub)->create(['markdown' => 'Other club secret']);

    $this->actingAs($user)->get(route('clubs.handbook.versions.index', $club))
        ->assertSuccessful()
        ->assertSee(__('handbook.history.version', ['number' => 1]))
        ->assertSee($user->name)
        ->assertDontSee('Other club secret');

    $this->get(route('clubs.handbook.versions.show', [$club, $version]))
        ->assertSuccessful()
        ->assertSee('<h1 id="earlier">Earlier</h1>', false)
        ->assertDontSee('javascript:', false);

    $this->get(route('clubs.handbook.versions.show', [$club, $otherVersion]))->assertNotFound();
    $this->actingAs(User::factory()->create())
        ->get(route('clubs.handbook.versions.index', $club))->assertNotFound();
});

test('a member can restore an earlier version without losing the current one', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();
    Member::factory()->for($club)->for($user)->create();

    foreach ([['# Original', 0], ['# Current', 1]] as [$markdown, $version]) {
        $this->actingAs($user)->put(route('clubs.handbook.update', $club), [
            'handbook_markdown' => $markdown,
            'handbook_version' => $version,
        ])->assertRedirect();
    }

    $original = $club->handbookVersions()->where('version', 1)->firstOrFail();

    $this->get(route('clubs.handbook.versions.show', [$club, $original]))
        ->assertSuccessful()
        ->assertSee(__('handbook.history.restore'));

    $this->post(route('clubs.handbook.versions.restore', [$club, $original]), ['handbook_version' => 2])
        ->assertRedirect(route('clubs.handbook.show', $club));

    expect($club->fresh()->handbook_markdown)->toBe('# Original')
        ->and($club->handbookVersions()->orderBy('version')->pluck('markdown')->all())
        ->toBe(['# Original', '# Current', '# Original']);

    $this->post(route('clubs.handbook.versions.restore', [$club, $original]), ['handbook_version' => 3])->assertRedirect();
    expect($club->handbookVersions()->count())->toBe(3);
});

test('a stale restore cannot replace a newer handbook version', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();
    Member::factory()->for($club)->for($user)->create();

    foreach ([['# Original', 0], ['# Current', 1]] as [$markdown, $version]) {
        $this->actingAs($user)->put(route('clubs.handbook.update', $club), [
            'handbook_markdown' => $markdown,
            'handbook_version' => $version,
        ])->assertRedirect();
    }

    $original = $club->handbookVersions()->where('version', 1)->firstOrFail();
    $this->get(route('clubs.handbook.versions.show', [$club, $original]))
        ->assertSee('name="handbook_version" value="2"', false);

    $this->put(route('clubs.handbook.update', $club), [
        'handbook_markdown' => '# Newer',
        'handbook_version' => 2,
    ])->assertRedirect();

    $this->followingRedirects()->from(route('clubs.handbook.versions.show', [$club, $original]))
        ->post(route('clubs.handbook.versions.restore', [$club, $original]), ['handbook_version' => 2])
        ->assertOk()
        ->assertSee(__('handbook.messages.conflict'));

    expect($club->fresh()->handbook_markdown)->toBe('# Newer')
        ->and($club->handbookVersions()->count())->toBe(3);
});

test('only club members can restore that clubs versions', function () {
    $club = Club::factory()->create(['handbook_markdown' => '# Current']);
    $otherClub = Club::factory()->create();
    $version = ClubHandbookVersion::factory()->for($club)->create(['markdown' => '# Old']);
    $otherVersion = ClubHandbookVersion::factory()->for($otherClub)->create();
    $member = User::factory()->create();
    Member::factory()->for($club)->for($member)->create();

    $this->actingAs($member)->post(route('clubs.handbook.versions.restore', [$club, $otherVersion]), ['handbook_version' => 0])->assertNotFound();
    $this->actingAs(User::factory()->create())
        ->post(route('clubs.handbook.versions.restore', [$club, $version]), ['handbook_version' => 0])->assertNotFound();

    expect($club->fresh()->handbook_markdown)->toBe('# Current');
});

test('the handbook lists rendered headings with unique working links', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create([
        'handbook_markdown' => "# Årsmøte\n\n## Practical **details**\n\n# Årsmøte\n\n```markdown\n# Not a heading\n```",
    ]);
    Member::factory()->for($club)->for($user)->create();

    $this->actingAs($user)->get(route('clubs.handbook.show', $club))
        ->assertSuccessful()
        ->assertSee(__('handbook.contents'))
        ->assertSee('href="#arsmote"', false)
        ->assertSee('id="arsmote"', false)
        ->assertSee('href="#practical-details"', false)
        ->assertSee('id="practical-details"', false)
        ->assertSee('href="#arsmote-2"', false)
        ->assertSee('id="arsmote-2"', false)
        ->assertDontSee('href="#not-a-heading"', false);
});

test('a handbook without headings does not show an empty contents list', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create(['handbook_markdown' => 'Plain guidance without headings.']);
    Member::factory()->for($club)->for($user)->create();

    $this->actingAs($user)->get(route('clubs.handbook.show', $club))
        ->assertSuccessful()
        ->assertSee('Plain guidance without headings.')
        ->assertDontSee(__('handbook.contents'));
});

test('a member can clear the handbook', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create(['handbook_markdown' => '# Old content']);
    Member::factory()->for($club)->for($user)->create();

    $this->actingAs($user)->put(route('clubs.handbook.update', $club), [
        'handbook_markdown' => '',
        'handbook_version' => 0,
    ])->assertRedirect(route('clubs.handbook.show', $club));

    expect($club->fresh()->handbook_markdown)->toBeNull();
    expect($club->handbookVersions()->orderBy('version')->pluck('markdown')->all())
        ->toBe(['# Old content', null]);
    $this->get(route('clubs.handbook.show', $club))->assertSee(__('handbook.empty_title'));
});

test('handbook validation rejects non text content and oversized content', function ($content) {
    $user = User::factory()->create();
    $club = Club::factory()->create();
    Member::factory()->for($club)->for($user)->create();

    $this->actingAs($user)->from(route('clubs.handbook.edit', $club))
        ->put(route('clubs.handbook.update', $club), ['handbook_markdown' => $content, 'handbook_version' => 0])
        ->assertRedirect(route('clubs.handbook.edit', $club))
        ->assertSessionHasErrors('handbook_markdown');
})->with([[['not text']], [str_repeat('a', 100001)]]);

test('guests and outsiders cannot access a club handbook', function () {
    $club = Club::factory()->create(['handbook_markdown' => 'Private club content']);
    $outsider = User::factory()->create();

    $this->get(route('clubs.handbook.show', $club))->assertRedirect(route('login'));
    $this->get(route('clubs.handbook.edit', $club))->assertRedirect(route('login'));
    $this->put(route('clubs.handbook.update', $club), ['handbook_markdown' => 'Changed', 'handbook_version' => 0])
        ->assertRedirect(route('login'));

    $this->actingAs($outsider)->get(route('clubs.handbook.show', $club))->assertNotFound();
    $this->get(route('clubs.handbook.edit', $club))->assertNotFound();
    $this->put(route('clubs.handbook.update', $club), ['handbook_markdown' => 'Changed', 'handbook_version' => 0])
        ->assertNotFound();

    expect($club->fresh()->handbook_markdown)->toBe('Private club content');
});
