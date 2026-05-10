<?php

namespace Tests\Feature\Api;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

/**
 * ==========================================================================
 * WalletBalanceTest — Test Saldo Wallet (Cumulative Balance)
 * ==========================================================================
 *
 * Test ini memverifikasi rumus saldo wallet:
 *   saldo = initial_balance
 *         + income + transfer_in
 *         - expense - transfer_out
 *
 * Dan aturan bisnis:
 * - Saldo tidak boleh negatif saat create expense.
 * - Update expense mengembalikan efek saldo lama sebelum cek amount baru.
 */
class WalletBalanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Family $family;
    private Wallet $wallet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->family = Family::factory()->create(['created_by' => $this->admin->id]);
        FamilyMember::factory()->admin()->create([
            'family_id' => $this->family->id,
            'user_id' => $this->admin->id,
        ]);
        $this->wallet = Wallet::factory()
            ->withInitialBalance(1_000_000)
            ->create(['family_id' => $this->family->id]);
    }

    /**
     * Helper — set token JWT pada request test.
     */
    private function authHeaders(): array
    {
        $token = JWTAuth::fromUser($this->admin);
        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_initial_balance_jadi_saldo_awal_wallet(): void
    {
        $this->assertSame(1_000_000.0, $this->wallet->calculateBalance());
    }

    public function test_income_menambah_saldo_wallet(): void
    {
        Transaction::factory()
            ->income()
            ->amount(500_000)
            ->forWallet($this->wallet)
            ->create(['user_id' => $this->admin->id]);

        $this->assertSame(1_500_000.0, $this->wallet->fresh()->calculateBalance());
    }

    public function test_expense_mengurangi_saldo_wallet(): void
    {
        Transaction::factory()
            ->expense()
            ->amount(300_000)
            ->forWallet($this->wallet)
            ->create(['user_id' => $this->admin->id]);

        $this->assertSame(700_000.0, $this->wallet->fresh()->calculateBalance());
    }

    public function test_saldo_tidak_boleh_negatif_saat_create_expense(): void
    {
        $response = $this->withHeaders($this->authHeaders())->postJson('/api/v1/transactions', [
            'wallet_id' => $this->wallet->id,
            'type' => 'expense',
            'amount' => 2_000_000, // saldo cuma 1jt → harus ditolak
            'description' => 'Over budget',
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('status', 'error');
        // Saldo wallet tidak berubah — tidak ada transaksi yang tercipta.
        $this->assertSame(1_000_000.0, $this->wallet->fresh()->calculateBalance());
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_saldo_cukup_boleh_create_expense(): void
    {
        $response = $this->withHeaders($this->authHeaders())->postJson('/api/v1/transactions', [
            'wallet_id' => $this->wallet->id,
            'type' => 'expense',
            'amount' => 400_000,
            'description' => 'Belanja',
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertStatus(201);
        $this->assertSame(600_000.0, $this->wallet->fresh()->calculateBalance());
    }

    public function test_rumus_saldo_kumulatif_konsisten(): void
    {
        // initial 1jt + income 500rb + transfer_in 200rb - expense 300rb - transfer_out 100rb = 1.3jt
        Transaction::factory()->income()->amount(500_000)->forWallet($this->wallet)->create(['user_id' => $this->admin->id]);
        Transaction::factory()->transferIn()->amount(200_000)->forWallet($this->wallet)->create(['user_id' => $this->admin->id]);
        Transaction::factory()->expense()->amount(300_000)->forWallet($this->wallet)->create(['user_id' => $this->admin->id]);
        Transaction::factory()->transferOut()->amount(100_000)->forWallet($this->wallet)->create(['user_id' => $this->admin->id]);

        $this->assertSame(1_300_000.0, $this->wallet->fresh()->calculateBalance());
    }

    public function test_transaksi_soft_deleted_tidak_dihitung_di_saldo(): void
    {
        $tx = Transaction::factory()
            ->income()
            ->amount(500_000)
            ->forWallet($this->wallet)
            ->create(['user_id' => $this->admin->id]);

        $this->assertSame(1_500_000.0, $this->wallet->fresh()->calculateBalance());

        $tx->delete(); // soft delete

        $this->assertSame(1_000_000.0, $this->wallet->fresh()->calculateBalance());
    }
}
