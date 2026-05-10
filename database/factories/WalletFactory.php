<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * ==========================================================================
 * WalletFactory — Factory wallet untuk testing
 * ==========================================================================
 *
 * State:
 * - savings()                   : tipe 'savings' + savings_target default
 * - withInitialBalance($amount) : set saldo awal (untuk skenario test saldo)
 *
 * @extends Factory<Wallet>
 */
class WalletFactory extends Factory
{
    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'name' => fake()->randomElement(['Makan', 'Transport', 'Hiburan', 'Listrik', 'Dompet Utama']),
            'color' => '#3B82F6',
            'icon' => 'pi pi-wallet',
            'type' => 'regular',
            'default_budget' => fake()->numberBetween(500_000, 5_000_000),
            'initial_balance' => 0,
            'savings_target' => null,
            'alert_threshold' => 80,
            'description' => null,
            'is_pinned' => false,
            'is_active' => true,
        ];
    }

    public function savings(): static
    {
        return $this->state([
            'type' => 'savings',
            'default_budget' => 0,
            'savings_target' => 10_000_000,
        ]);
    }

    public function withInitialBalance(float $amount): static
    {
        return $this->state(['initial_balance' => $amount]);
    }
}
