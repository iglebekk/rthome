<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('club_handbook_versions', function (Blueprint $table): void {
            $table->boolean('is_imported')->default(false);
        });

        $capturedAt = now();

        DB::table('clubs')
            ->whereNotNull('handbook_markdown')
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('club_handbook_versions')
                    ->whereColumn('club_handbook_versions.club_id', 'clubs.id');
            })
            ->orderBy('id')
            ->chunkById(100, function (Collection $clubs) use ($capturedAt): void {
                DB::table('club_handbook_versions')->insert($clubs->map(fn (object $club): array => [
                    'club_id' => $club->id,
                    'editor_id' => null,
                    'version' => 1,
                    'markdown' => $club->handbook_markdown,
                    'is_imported' => true,
                    'created_at' => $capturedAt,
                    'updated_at' => $capturedAt,
                ])->all());
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('club_handbook_versions', function (Blueprint $table): void {
            $table->dropColumn('is_imported');
        });
    }
};
