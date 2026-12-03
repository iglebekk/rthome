<?php

use App\Models\Club;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('a member edits the handbook visually and as raw markdown', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();
    Member::factory()->for($club)->for($user)->create();

    $this->actingAs($user);

    visit(route('clubs.handbook.edit', $club))
        ->assertScript("document.querySelector('[data-handbook-visual]').hidden === false")
        ->click('[data-handbook-canvas] [contenteditable="true"]')
        ->type('[data-handbook-canvas] [contenteditable="true"]', 'Welcome')
        ->click('[data-handbook-mode="markdown"]')
        ->assertScript("document.querySelector('textarea[name=handbook_markdown]').value.includes('Welcome')")
        ->fill('handbook_markdown', "# Club rules\n\n**All welcome**")
        ->click('[data-handbook-mode="visual"]')
        ->assertScript("document.querySelector('[data-handbook-canvas]').textContent.includes('All welcome')")
        ->click('[data-handbook-mode="markdown"]')
        ->assertScript("document.querySelector('textarea[name=handbook_markdown]').value.includes('**All welcome**')")
        ->click(__('app.actions.save'))
        ->assertSee('Club rules')
        ->assertNoJavaScriptErrors();

    expect($club->fresh()->handbook_markdown)->toContain('**All welcome**');
});

test('a member can jump to a handbook heading on mobile', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create([
        'handbook_markdown' => "# First section\n\nSome text.\n\n## Second section\n\nMore text.",
    ]);
    Member::factory()->for($club)->for($user)->create();

    $this->actingAs($user);

    visit(route('clubs.handbook.show', $club))
        ->on()->mobile()
        ->assertSee(__('handbook.contents'))
        ->click('[data-test="handbook-mobile-contents-trigger"]')
        ->assertScript("getComputedStyle(document.querySelector('[data-test=handbook-mobile-contents-menu]')).display !== 'none'")
        ->click('[data-test="handbook-mobile-contents-menu"] a[href="#second-section"]')
        ->assertScript('window.location.hash === "#second-section"')
        ->assertNoJavaScriptErrors();
});

test('handbook actions remain visible without the page title while editing', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create([
        'handbook_markdown' => str_repeat("A paragraph in the handbook.\n\n", 80),
    ]);
    Member::factory()->for($club)->for($user)->create();

    $this->actingAs($user);

    visit(route('clubs.handbook.edit', $club))
        ->assertScript("document.querySelector('[data-test=handbook-save]').form.id === 'club-handbook-editor'")
        ->assertScript("(() => { const scroller = document.querySelector('main').parentElement; const canvas = document.querySelector('[data-handbook-canvas]'); scroller.scrollTop = canvas.getBoundingClientRect().top - scroller.getBoundingClientRect().top + scroller.scrollTop + canvas.offsetHeight / 2; const actions = document.querySelector('[data-test=handbook-actions]').getBoundingClientRect(); return scroller.scrollTop > 0 && document.querySelector('main header').getBoundingClientRect().bottom < 0 && actions.top >= scroller.getBoundingClientRect().top && actions.bottom < scroller.getBoundingClientRect().bottom; })()")
        ->assertNoJavaScriptErrors();

    visit(route('clubs.handbook.edit', $club))
        ->on()->mobile()
        ->assertScript("document.querySelector('[data-test=handbook-save]').form.id === 'club-handbook-editor'")
        ->assertScript("(() => { const canvas = document.querySelector('[data-handbook-canvas]'); window.scrollTo(0, canvas.getBoundingClientRect().top + window.scrollY + canvas.offsetHeight / 2); const actions = document.querySelector('[data-test=handbook-actions]').getBoundingClientRect(); return window.scrollY > 0 && document.querySelector('main header').getBoundingClientRect().bottom < 0 && actions.top >= 0 && actions.bottom < window.innerHeight; })()")
        ->assertNoJavaScriptErrors();
});
