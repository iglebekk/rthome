<?php

namespace App\Actions;

use App\Models\Club;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveClubHandbookAction
{
    public function handle(User $user, int $clubId, ?string $markdown, int $expectedVersion): Club
    {
        return DB::transaction(function () use ($user, $clubId, $markdown, $expectedVersion): Club {
            $club = $user->clubs()->lockForUpdate()->findOrFail($clubId);
            $latest = $club->handbookVersions()->orderByDesc('version')->first();

            if (($latest?->version ?? 0) !== $expectedVersion) {
                throw ValidationException::withMessages([
                    'handbook_version' => __('handbook.messages.conflict'),
                ]);
            }

            if ($club->handbook_markdown === $markdown) {
                return $club;
            }

            if ($latest === null && $club->handbook_markdown !== null) {
                $latest = $club->handbookVersions()->create([
                    'editor_id' => null,
                    'version' => 1,
                    'markdown' => $club->handbook_markdown,
                    'is_imported' => true,
                ]);
            }

            $club->update(['handbook_markdown' => $markdown]);
            $club->handbookVersions()->create([
                'editor_id' => $user->getKey(),
                'version' => ($latest?->version ?? 0) + 1,
                'markdown' => $markdown,
            ]);

            return $club;
        });
    }
}
