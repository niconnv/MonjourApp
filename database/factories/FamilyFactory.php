<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * ==========================================================================
 * FamilyFactory — Factory untuk seeding & testing keluarga
 * ==========================================================================
 *
 * Dipakai di test untuk bikin data keluarga dengan cepat.
 *
 * CONTOH PEMAKAIAN:
 * Family::factory()->create();  // Family dengan creator baru
 * Family::factory()->create(['created_by' => $user->id]);
 *
 * @extends Factory<Family>
 */
class FamilyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->lastName() . ' Family',
            // 6 char alphanumeric uppercase, mirip format invite code di app.
            'invite_code' => strtoupper(Str::random(6)),
            'created_by' => User::factory(),
        ];
    }
}
