<?php

namespace App\Models;

// Uncomment baris di bawah untuk mengaktifkan verifikasi email
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

/**
 * ==========================================================================
 * User Model - Representasi Data User di Database
 * ==========================================================================
 *
 * Model adalah representasi dari tabel di database.
 * Model User ini merepresentasikan tabel 'users'.
 *
 * EXTENDS Authenticatable:
 * - User extends Authenticatable (bukan Model biasa)
 * - Authenticatable menyediakan fitur autentikasi: login, logout, remember me, dll
 * - Ini yang membuat Auth::login($user) bisa bekerja
 *
 * IMPLEMENTS JWTSubject:
 * - Wajib ditambahkan agar model User bisa menghasilkan JWT token
 * - Menyediakan 2 method: getJWTIdentifier() dan getJWTCustomClaims()
 * - Tanpa interface ini, jwt-auth tidak tahu cara membuat token untuk User
 *
 * ATTRIBUTE PHP 8 (Laravel 13):
 * #[Fillable] dan #[Hidden] adalah cara modern (PHP 8 Attributes) untuk
 * mendefinisikan properti model. Sebelumnya menggunakan property $fillable dan $hidden.
 *
 * TRAITS yang digunakan:
 * - HasFactory  = Memungkinkan pembuatan data dummy untuk testing (User::factory()->create())
 * - Notifiable  = Memungkinkan user menerima notifikasi (email, SMS, dll)
 *
 * UNTUK MENGAKTIFKAN VERIFIKASI EMAIL:
 * Ubah class declaration menjadi:
 * class User extends Authenticatable implements MustVerifyEmail, JWTSubject
 * Dan uncomment "use Illuminate\Contracts\Auth\MustVerifyEmail;" di atas
 */

// #[Fillable] = kolom yang BOLEH diisi secara massal (mass assignment)
// Ini adalah BEST PRACTICE keamanan untuk mencegah "Mass Assignment Vulnerability"
// Hanya kolom name, email, dan password yang bisa diisi via User::create([...])
// Tanpa ini, hacker bisa menambahkan field seperti 'is_admin' => true
#[Fillable(['name', 'email', 'password', 'avatar', 'timezone', 'locale', 'theme'])]

// #[Hidden] = kolom yang DISEMBUNYIKAN saat model dikonversi ke array/JSON
// Ini mencegah data sensitif seperti password dan remember_token
// terekspos saat kita return user data sebagai API response
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    // HasUuids = trait dari Laravel yang otomatis generate UUID saat membuat user baru
    // Tanpa trait ini, UUID tidak akan otomatis terisi dan akan error saat insert
    use HasFactory, HasUuids, Notifiable;

    /**
     * Definisikan casting untuk kolom tertentu.
     *
     * CASTING = mengubah tipe data saat membaca/menulis dari database
     *
     * - 'email_verified_at' => 'datetime'
     *   Kolom ini disimpan sebagai string di database, tapi saat diakses
     *   di PHP, otomatis diubah menjadi objek Carbon (untuk manipulasi tanggal)
     *   Contoh: $user->email_verified_at->diffForHumans() → "2 hours ago"
     *
     * - 'password' => 'hashed'
     *   BEST PRACTICE: Casting 'hashed' otomatis meng-hash password saat di-set
     *   Jadi kita bisa tulis: $user->password = 'plain-text'
     *   Dan Laravel otomatis menyimpan versi hash-nya ke database
     *   Ini mencegah developer lupa Hash::make() dan menyimpan plain text
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI MonjourApp
    |--------------------------------------------------------------------------
    |
    | Relasi user dengan fitur-fitur MonjourApp.
    | User bisa menjadi anggota keluarga, mencatat transaksi, dll.
    */

    /**
     * Keanggotaan user di keluarga (lewat tabel family_members).
     * Satu user bisa menjadi anggota satu keluarga.
     */
    public function familyMember(): HasOne
    {
        return $this->hasOne(FamilyMember::class);
    }

    /**
     * Semua transaksi yang dicatat oleh user ini.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Semua activity log yang dibuat user ini.
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Semua notifikasi untuk user ini.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Konfigurasi widget dashboard user ini.
     */
    public function dashboardWidgets(): HasMany
    {
        return $this->hasMany(UserDashboardWidget::class);
    }

    /*
    |--------------------------------------------------------------------------
    | JWT METHODS (Wajib untuk JWTSubject interface)
    |--------------------------------------------------------------------------
    |
    | Dua method di bawah ini WAJIB ada karena kita implement JWTSubject.
    | Method ini memberi tahu jwt-auth cara mengidentifikasi user dalam token.
    */

    /**
     * Mendapatkan identifier (pengenal) yang akan disimpan di dalam JWT token.
     *
     * Biasanya ini adalah primary key (id) dari user.
     * Nilai ini akan masuk ke "sub" (subject) claim di JWT payload.
     *
     * Contoh payload JWT:
     * {
     *   "sub": 1,        ← ini dari getJWTIdentifier() (user id = 1)
     *   "iat": 1234567,  ← issued at (waktu token dibuat)
     *   "exp": 1234867   ← expiration (waktu token kadaluarsa)
     * }
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey(); // getKey() = mendapatkan primary key (id)
    }

    /**
     * Menambahkan custom claims ke JWT payload.
     *
     * Claims adalah data tambahan yang ingin kita simpan di dalam token.
     * Contoh: role user, nama, dll.
     *
     * BEST PRACTICE:
     * - Jangan simpan data sensitif di JWT (password, secret, dll)
     *   karena JWT bisa di-decode oleh siapa saja (hanya signature yang rahasia)
     * - Simpan data minimal saja (token menjadi lebih kecil & ringan)
     * - Untuk data yang sering berubah, lebih baik query ke database
     *
     * Return array kosong jika tidak ada custom claims.
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }
}
