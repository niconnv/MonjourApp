<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * ==========================================================================
 * TransactionFactory — Factory transaksi untuk testing
 * ==========================================================================
 *
 * Default: income Rp 100.000, tanggal hari ini.
 * State: income(), expense(), transferOut(), transferIn(), amount($n),
 *        onDate($date), forWallet($wallet).
 *
 * PENTING: family_id dan wallet_id harus konsisten. Helper `forWallet()`
 * memastikan hal itu (mengambil family_id dari wallet).
 *
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'user_id' => User::factory(),
            'wallet_id' => Wallet::factory(),
            'transfer_group_id' => null,
            'recurring_transaction_id' => null,
            'type' => 'income',
            'amount' => 100_000,
            'description' => fake()->sentence(3),
            'note' => null,
            'transaction_date' => now()->toDateString(),
        ];
    }

    public function income(): static
    {
        return $this->state(['type' => 'income']);
    }

    public function expense(): static
    {
        return $this->state(['type' => 'expense']);
    }

    public function transferOut(?string $groupId = null): static
    {
        return $this->state([
            'type' => 'transfer_out',
            'transfer_group_id' => $groupId,
        ]);
    }

    public function transferIn(?string $groupId = null): static
    {
        return $this->state([
            'type' => 'transfer_in',
            'transfer_group_id' => $groupId,
        ]);
    }

    public function amount(float $amount): static
    {
        return $this->state(['amount' => $amount]);
    }

    public function onDate(string $date): static
    {
        return $this->state(['transaction_date' => $date]);
    }

    /**
     * Set wallet sekaligus ambil family_id dari wallet itu supaya konsisten.
     */
    public function forWallet(Wallet $wallet): static
    {
        return $this->state([
            'wallet_id' => $wallet->id,
            'family_id' => $wallet->family_id,
        ]);
    }
}
