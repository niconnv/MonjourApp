<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * ==========================================================================
 * FamilyMemberFactory — Factory pivot user-family
 * ==========================================================================
 *
 * Default role: admin (supaya test punya akses penuh).
 * Override dengan state admin()/member()/viewer() atau langsung pass ['role' => '...'].
 *
 * @extends Factory<FamilyMember>
 */
class FamilyMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'user_id' => User::factory(),
            'role' => 'admin',
            'joined_at' => now(),
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => 'admin']);
    }

    public function member(): static
    {
        return $this->state(['role' => 'member']);
    }

    public function viewer(): static
    {
        return $this->state(['role' => 'viewer']);
    }
}
