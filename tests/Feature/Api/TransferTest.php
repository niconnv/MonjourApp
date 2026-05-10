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
 * TransferTest — Test Transfer Antar Wallet
 * ==========================================================================
 *
 * Memverifikasi:
 * - Transfer sukses membuat pasangan transfer_out + transfer_in dengan
 *   transfer_group_id sama.
 * - Saldo wallet asal berkurang dan tujuan bertambah.
 * - Saldo tidak cukup → 422 dan tidak ada transaksi tercipta (atomik).
 * - Delete transfer menghapus KEDUA sisi pasangan.
 * - Update transfer mengubah amount kedua sisi.
 * - Transfer ke wallet milik keluarga lain ditolak.
 * - Transfer ke wallet yang sama (from == to) ditolak.
 */
class TransferTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Family $family;
    private Wallet $from;
    private Wallet $to;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->family = Family::factory()->create(['created_by' => $this->admin->id]);
        FamilyMember::factory()->admin()->create([
            'family_id' => $this->family->id,
            'user_id' => $this->admin->id,
        ]);

        $this->from = Wallet::factory()
            ->withInitialBalance(1_000_000)
            ->create(['family_id' => $this->family->id, 'name' => 'Dompet Utama']);

        $this->to = Wallet::factory()
            ->create(['family_id' => $this->family->id, 'name' => 'Makan']);
    }

    private function authHeaders(): array
    {
        $token = JWTAuth::fromUser($this->admin);
        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_transfer_sukses_bikin_pasangan_out_dan_in(): void
    {
        $response = $this->withHeaders($this->authHeaders())->postJson('/api/v1/transfers', [
            'from_wallet_id' => $this->from->id,
            'to_wallet_id' => $this->to->id,
            'amount' => 300_000,
            'description' => 'Alokasi makan',
        ]);

        $response->assertStatus(201);
        $groupId = $response->json('data.transfer_group_id');
        $this->assertNotEmpty($groupId);

        // Pasangan tercipta
        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseHas('transactions', [
            'transfer_group_id' => $groupId,
            'wallet_id' => $this->from->id,
            'type' => 'transfer_out',
        ]);
        $this->assertDatabaseHas('transactions', [
            'transfer_group_id' => $groupId,
            'wallet_id' => $this->to->id,
            'type' => 'transfer_in',
        ]);

        // Saldo sesuai
        $this->assertSame(700_000.0, $this->from->fresh()->calculateBalance());
        $this->assertSame(300_000.0, $this->to->fresh()->calculateBalance());
    }

    public function test_transfer_saldo_kurang_ditolak_422(): void
    {
        $response = $this->withHeaders($this->authHeaders())->postJson('/api/v1/transfers', [
            'from_wallet_id' => $this->from->id,
            'to_wallet_id' => $this->to->id,
            'amount' => 5_000_000, // saldo cuma 1jt
            'description' => 'Over transfer',
        ]);

        $response->assertStatus(422);

        // Tidak ada transaksi tercipta — atomik.
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(1_000_000.0, $this->from->fresh()->calculateBalance());
        $this->assertSame(0.0, $this->to->fresh()->calculateBalance());
    }

    public function test_transfer_ke_wallet_sama_ditolak(): void
    {
        $response = $this->withHeaders($this->authHeaders())->postJson('/api/v1/transfers', [
            'from_wallet_id' => $this->from->id,
            'to_wallet_id' => $this->from->id,
            'amount' => 100_000,
            'description' => 'Invalid',
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_transfer_ke_wallet_beda_family_ditolak(): void
    {
        // Buat keluarga lain dengan wallet
        $otherUser = User::factory()->create();
        $otherFamily = Family::factory()->create(['created_by' => $otherUser->id]);
        $otherWallet = Wallet::factory()->create(['family_id' => $otherFamily->id]);

        $response = $this->withHeaders($this->authHeaders())->postJson('/api/v1/transfers', [
            'from_wallet_id' => $this->from->id,
            'to_wallet_id' => $otherWallet->id, // wallet bukan milik family user
            'amount' => 100_000,
            'description' => 'Cross-family attempt',
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_delete_transfer_menghapus_kedua_sisi(): void
    {
        // Buat transfer dulu
        $create = $this->withHeaders($this->authHeaders())->postJson('/api/v1/transfers', [
            'from_wallet_id' => $this->from->id,
            'to_wallet_id' => $this->to->id,
            'amount' => 200_000,
            'description' => 'Test delete',
        ]);
        $groupId = $create->json('data.transfer_group_id');

        // Pastikan 2 row aktif
        $this->assertSame(2, Transaction::where('transfer_group_id', $groupId)->count());

        // Delete
        $delete = $this->withHeaders($this->authHeaders())
            ->deleteJson("/api/v1/transfers/{$groupId}");
        $delete->assertStatus(200);

        // Keduanya soft-deleted (tidak muncul tanpa withTrashed)
        $this->assertSame(0, Transaction::where('transfer_group_id', $groupId)->count());
        $this->assertSame(2, Transaction::withTrashed()->where('transfer_group_id', $groupId)->count());

        // Saldo kembali ke awal (karena soft-deleted tidak dihitung)
        $this->assertSame(1_000_000.0, $this->from->fresh()->calculateBalance());
        $this->assertSame(0.0, $this->to->fresh()->calculateBalance());
    }

    public function test_update_transfer_mengubah_amount_kedua_sisi(): void
    {
        $create = $this->withHeaders($this->authHeaders())->postJson('/api/v1/transfers', [
            'from_wallet_id' => $this->from->id,
            'to_wallet_id' => $this->to->id,
            'amount' => 200_000,
            'description' => 'Awal',
        ]);
        $groupId = $create->json('data.transfer_group_id');

        // Naikkan amount menjadi 400rb (saldo asal 800rb setelah transfer, cukup menaikkan)
        // Formula: available = saldo_skrg + amount_lama = 800rb + 200rb = 1jt >= 400rb ✓
        $patch = $this->withHeaders($this->authHeaders())
            ->patchJson("/api/v1/transfers/{$groupId}", [
                'amount' => 400_000,
                'description' => 'Revisi',
            ]);
        $patch->assertStatus(200);

        // Kedua row ter-update
        $rows = Transaction::where('transfer_group_id', $groupId)->get();
        $this->assertCount(2, $rows);
        foreach ($rows as $row) {
            $this->assertSame('400000.00', $row->amount);
            $this->assertSame('Revisi', $row->description);
        }

        // Saldo: from = 1jt - 400rb = 600rb; to = 400rb
        $this->assertSame(600_000.0, $this->from->fresh()->calculateBalance());
        $this->assertSame(400_000.0, $this->to->fresh()->calculateBalance());
    }

    public function test_update_transfer_saldo_kurang_ditolak(): void
    {
        $create = $this->withHeaders($this->authHeaders())->postJson('/api/v1/transfers', [
            'from_wallet_id' => $this->from->id,
            'to_wallet_id' => $this->to->id,
            'amount' => 200_000,
            'description' => 'Awal',
        ]);
        $groupId = $create->json('data.transfer_group_id');

        // Coba naikkan jadi 5jt (available = 800rb + 200rb = 1jt < 5jt) → ditolak
        $patch = $this->withHeaders($this->authHeaders())
            ->patchJson("/api/v1/transfers/{$groupId}", [
                'amount' => 5_000_000,
                'description' => 'Over',
            ]);
        $patch->assertStatus(422);

        // Amount tidak berubah, tetap 200rb
        $rows = Transaction::where('transfer_group_id', $groupId)->get();
        foreach ($rows as $row) {
            $this->assertSame('200000.00', $row->amount);
        }
    }
}
