<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verifikasi email (kode OTP) sebelum pendaftaran akun diteruskan ke Administrator.
 *
 * Data pendaftaran disimpan sementara (terenkripsi) sampai pendaftar memasukkan
 * kode OTP yang dikirim ke emailnya. Jumlah percobaan dicatat di server sehingga
 * tidak bisa direset dari sisi browser.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifikasi_pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();          // SHA-256 token sesi pendaftar
            $table->string('email')->index();
            $table->string('kode_hash', 64);                // HMAC-SHA256 kode OTP
            $table->text('data');                           // data pendaftaran terenkripsi
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->unsignedTinyInteger('jumlah_kirim')->default(1);
            $table->timestamp('dikirim_pada')->nullable();
            $table->timestamp('kedaluwarsa_pada');
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_pendaftaran');
    }
};
