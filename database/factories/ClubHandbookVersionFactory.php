<?php

namespace Database\Factories;

use App\Models\Club;
use App\Models\ClubHandbookVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClubHandbookVersion>
 */
class ClubHandbookVersionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'club_id' => Club::factory(),
            'editor_id' => User::factory(),
            'version' => 1,
            'markdown' => '# '.fake()->sentence(3),
            'is_imported' => false,
        ];
    }
}
