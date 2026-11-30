<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Pendaftaran yang menunggu verifikasi email (kode OTP).
 * Baris dihapus setelah kode benar (akun dibuat), dibatalkan, atau kedaluwarsa.
 */
class VerifikasiPendaftaran extends Model
{
    protected $table = 'verifikasi_pendaftaran';

    /** Masa berlaku kode (menit). */
    public const MASA_BERLAKU = 10;

    /** Batas salah memasukkan kode untuk satu kode. */
    public const MAKS_PERCOBAAN = 5;

    /** Jeda minimal sebelum kirim ulang kode (detik). */
    public const JEDA_KIRIM = 60;

    /** Batas pengiriman kode untuk satu pendaftaran. */
    public const MAKS_KIRIM = 5;

    protected $fillable = [
        'token', 'email', 'kode_hash', 'data', 'percobaan', 'jumlah_kirim',
        'dikirim_pada', 'kedaluwarsa_pada', 'ip',
    ];

    protected $casts = [
        'data' => 'encrypted:array',
        'dikirim_pada' => 'datetime',
        'kedaluwarsa_pada' => 'datetime',
    ];

    /** Kode OTP 6 digit acak yang aman secara kriptografis. */
    public static function buatKode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /** Token acak untuk sesi pendaftar; yang disimpan di database hanya hash-nya. */
    public static function buatToken(): string
    {
        return Str::random(48);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function hashKode(string $kode): string
    {
        return hash_hmac('sha256', $kode, (string) config('app.key'));
    }

    public static function dariToken(?string $token): ?self
    {
        return $token ? static::where('token', static::hashToken($token))->first() : null;
    }

    public function cocok(string $kode): bool
    {
        return hash_equals($this->kode_hash, static::hashKode($kode));
    }

    public function kedaluwarsa(): bool
    {
        return $this->kedaluwarsa_pada->isPast();
    }

    /** Detik tersisa sebelum boleh kirim ulang kode. */
    public function sisaJedaKirim(): int
    {
        $boleh = $this->dikirim_pada?->copy()->addSeconds(self::JEDA_KIRIM);

        return $boleh ? max(0, (int) ceil(now()->diffInSeconds($boleh, false))) : 0;
    }

    /** Email disamarkan untuk ditampilkan, mis. "ra*****@gmail.com". */
    public function emailSamar(): string
    {
        [$nama, $domain] = explode('@', $this->email, 2) + [1 => ''];
        $tampil = mb_substr($nama, 0, min(2, mb_strlen($nama)));

        return $tampil.str_repeat('*', min(5, max(3, mb_strlen($nama) - 2))).'@'.$domain;
    }
}
