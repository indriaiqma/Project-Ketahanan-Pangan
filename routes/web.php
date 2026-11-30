<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BidangController;
use App\Http\Controllers\DataBidangController;
use App\Http\Controllers\ModulDataController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KawasanHutanController;
use App\Http\Controllers\LupaPasswordController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\LahanKritisController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;


/*
|--------------------------------------------------------------------------
| LOGIN
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

/*
|--------------------------------------------------------------------------
| LUPA PASSWORD (Admin & Petugas)
|--------------------------------------------------------------------------
| 1) tautan reset ke email  2) cadangan: permintaan reset ke Administrator
*/

Route::middleware('guest')->group(function () {
    // Pendaftaran akun Petugas (aktif setelah disetujui Administrator)
    Route::get('/daftar', [PendaftaranController::class, 'form'])
        ->name('daftar');

    Route::post('/daftar', [PendaftaranController::class, 'simpan'])
        ->middleware('throttle:daftar')
        ->name('daftar.simpan');

    // Verifikasi email pendaftar dengan kode OTP
    Route::get('/daftar/verifikasi', [PendaftaranController::class, 'formVerifikasi'])
        ->name('daftar.verifikasi');

    Route::post('/daftar/verifikasi', [PendaftaranController::class, 'verifikasi'])
        ->middleware('throttle:otp')
        ->name('daftar.verifikasi.cek');

    Route::post('/daftar/verifikasi/kirim-ulang', [PendaftaranController::class, 'kirimUlang'])
        ->middleware('throttle:otp')
        ->name('daftar.verifikasi.ulang');

    Route::post('/daftar/verifikasi/batal', [PendaftaranController::class, 'batal'])
        ->name('daftar.verifikasi.batal');

    Route::get('/lupa-password', [LupaPasswordController::class, 'form'])
        ->name('password.request');

    Route::post('/lupa-password/email', [LupaPasswordController::class, 'kirimEmail'])
        ->middleware('throttle:lupa-password')
        ->name('password.email');

    Route::post('/lupa-password/admin', [LupaPasswordController::class, 'mintaAdmin'])
        ->middleware('throttle:lupa-password')
        ->name('password.admin');

    Route::get('/reset-password/{token}', [LupaPasswordController::class, 'formReset'])
        ->name('password.reset');

    Route::post('/reset-password', [LupaPasswordController::class, 'reset'])
        ->middleware('throttle:reset-password')
        ->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');


/*
|--------------------------------------------------------------------------
| SITUS PUBLIK
|--------------------------------------------------------------------------
| Semua URL tanpa /admin terbuka untuk masyarakat tanpa login (hanya-baca).
| Login hanya untuk Admin & Petugas yang mengelola data di /admin.
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| BERANDA (landing page)
|--------------------------------------------------------------------------
*/

Route::get('/', [DashboardController::class, 'index'])
    ->name('dashboard');


/*
|--------------------------------------------------------------------------
| KAWASAN HUTAN - PUBLIK
|--------------------------------------------------------------------------
*/

Route::get('/kawasan-hutan', [KawasanHutanController::class, 'index'])
    ->name('kawasan-hutan.index');

Route::get('/kawasan-hutan/export', [KawasanHutanController::class, 'export'])
    ->middleware('auth')
    ->name('kawasan-hutan.export');

Route::get('/kawasan-hutan/{kawasanHutan}', [KawasanHutanController::class, 'show'])
    ->whereNumber('kawasanHutan')
    ->name('kawasan-hutan.show');


/*
|--------------------------------------------------------------------------
| LAHAN KRITIS - PUBLIK
|--------------------------------------------------------------------------
*/

Route::get('/lahan-kritis', [LahanKritisController::class, 'index'])
    ->name('lahan-kritis.index');

Route::get('/lahan-kritis/export', [LahanKritisController::class, 'export'])
    ->middleware('auth')
    ->name('lahan-kritis.export');

Route::get('/lahan-kritis/{lahanKriti}', [LahanKritisController::class, 'show'])
    ->whereNumber('lahanKriti')
    ->name('lahan-kritis.show');


/*
|--------------------------------------------------------------------------
| LINGKUNGAN HIDUP (route lama)
|--------------------------------------------------------------------------
*/

Route::permanentRedirect('/lingkungan-hidup', '/data/sarana-prasarana/lingkungan-hidup')
    ->name('lingkungan-hidup');


/*
|--------------------------------------------------------------------------
| SDM (route lama)
|--------------------------------------------------------------------------
*/

Route::permanentRedirect('/sdm', '/data/kemasyarakatan')
    ->name('sdm');


/*
|--------------------------------------------------------------------------
| DATA BIDANG (situs publik, hanya-baca, tanpa login)
|--------------------------------------------------------------------------
| Masyarakat melihat hasil input Admin & Petugas di seluruh bidang.
| Export Excel & unduh lampiran tetap khusus pengguna yang login.
|--------------------------------------------------------------------------
*/

// Pertanian & Perkebunan dan Peternakan pindah ke menu khusus (dulu di Sub Bidang Pembangunan Ekonomi II)
foreach (['pertanian-perkebunan', 'peternakan'] as $pindah) {
    Route::permanentRedirect("/data/pembangunan-ekonomi/$pindah", "/data/pertanian-peternakan/$pindah");
    Route::permanentRedirect("/admin/bidang/pembangunan-ekonomi/$pindah", "/admin/bidang/pertanian-peternakan/$pindah");
}

Route::prefix('data')->group(function () {
    Route::get('/', [DataBidangController::class, 'index'])
        ->name('data.index');

    Route::middleware('bidang:publik')->group(function () {
        Route::get('/{bidang}', [DataBidangController::class, 'bidang'])
            ->name('data.bidang');

        Route::get('/{bidang}/{modul}', [DataBidangController::class, 'modul'])
            ->name('data.modul');
    });

    Route::middleware(['auth', 'bidang:lihat'])->group(function () {
        Route::get('/{bidang}/{modul}/export', [ModulDataController::class, 'export'])
            ->name('data.export');

        Route::get('/{bidang}/{modul}/lampiran/{lampiran}', [ModulDataController::class, 'lampiran'])
            ->whereNumber('lampiran')
            ->name('data.lampiran');
    });
});


/*
|--------------------------------------------------------------------------
| PROFIL (Admin & Petugas)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin,petugas'])->prefix('admin')->group(function () {
    Route::get('/profile', [ProfileController::class, 'index'])
        ->name('admin.profile');

    Route::put('/profile', [ProfileController::class, 'update'])
        ->name('admin.profile.update');

    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('admin.profile.password');
});



/*
|--------------------------------------------------------------------------
| ADMIN
|--------------------------------------------------------------------------
| Semua URL /admin/... membutuhkan login Admin atau Petugas.
| - Petugas     : + tambah, ubah, hapus, import di sub bidang tugasnya
| - Admin       : + kelola pengguna (role:admin)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin,petugas', 'wajib.ganti'])->prefix('admin')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD ADMIN
    |--------------------------------------------------------------------------
    */

    Route::get('/', [DashboardController::class, 'adminIndex'])
        ->name('admin.dashboard');


    /*
    |--------------------------------------------------------------------------
    | ROUTE LAMA LINGKUNGAN HIDUP & SDM
    |--------------------------------------------------------------------------
    | Kini menjadi bagian struktur bidang (config/bidang.php). Nama route
    | dipertahankan agar tautan lama tetap berfungsi (redirect permanen).
    */

    Route::permanentRedirect('/lingkungan-hidup', '/admin/bidang/sarana-prasarana/lingkungan-hidup')
        ->name('admin.lingkungan-hidup.index');

    Route::permanentRedirect('/sdm', '/admin/bidang/kemasyarakatan')
        ->name('admin.sdm.index');


    /*
    |--------------------------------------------------------------------------
    | BIDANG & MODUL (struktur dari config/bidang.php)
    |--------------------------------------------------------------------------
    | - bidang:lihat  : bidang harus ada (dan tidak disembunyikan untuk user)
    | - bidang:ubah   : petugas harus ditugaskan di sub bidang modul tersebut
    */

    Route::middleware('bidang:lihat')->group(function () {
        Route::get('/bidang/{bidang}', [BidangController::class, 'show'])
            ->name('admin.bidang.show');

        Route::get('/bidang/{bidang}/{modul}', [BidangController::class, 'modul'])
            ->name('admin.bidang.modul');

        // Modul data generik (lihat config/modul_data.php)
        Route::get('/bidang/{bidang}/{modul}/export', [ModulDataController::class, 'export'])
            ->name('admin.modul.export');

        Route::get('/bidang/{bidang}/{modul}/lampiran/{lampiran}', [ModulDataController::class, 'lampiran'])
            ->whereNumber('lampiran')
            ->name('admin.modul.lampiran');
    });

    Route::middleware(['role:admin,petugas', 'bidang:ubah'])->group(function () {
        Route::get('/bidang/{bidang}/{modul}/tambah', [ModulDataController::class, 'create'])
            ->name('admin.modul.create');

        Route::post('/bidang/{bidang}/{modul}', [ModulDataController::class, 'store'])
            ->name('admin.modul.store');

        Route::get('/bidang/{bidang}/{modul}/{id}/edit', [ModulDataController::class, 'edit'])
            ->whereNumber('id')
            ->name('admin.modul.edit');

        Route::put('/bidang/{bidang}/{modul}/{id}', [ModulDataController::class, 'update'])
            ->whereNumber('id')
            ->name('admin.modul.update');
    });

    Route::delete('/bidang/{bidang}/{modul}/{id}', [ModulDataController::class, 'destroy'])
        ->whereNumber('id')
        ->middleware('bidang:ubah')
        ->name('admin.modul.destroy');




    /*
    |--------------------------------------------------------------------------
    | USERS (khusus Admin)
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin')->group(function () {

    Route::get('/users', [UserController::class, 'index'])
        ->name('admin.users.index');

    Route::get('/users/tambah', [UserController::class, 'create'])
        ->name('admin.users.create');

    Route::post('/users', [UserController::class, 'store'])
        ->name('admin.users.store');

    Route::get('/users/{user}/edit', [UserController::class, 'edit'])
        ->whereNumber('user')
        ->name('admin.users.edit');

    Route::put('/users/{user}', [UserController::class, 'update'])
        ->whereNumber('user')
        ->name('admin.users.update');

    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->whereNumber('user')
        ->name('admin.users.destroy');

    // Persetujuan pendaftaran akun
    Route::post('/users/{user}/setujui', [UserController::class, 'setujui'])
        ->whereNumber('user')
        ->name('admin.users.setujui');

    Route::post('/users/{user}/tolak', [UserController::class, 'tolak'])
        ->whereNumber('user')
        ->name('admin.users.tolak');

    // Reset password: buat password sementara (pengguna wajib menggantinya saat login)
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
        ->whereNumber('user')
        ->name('admin.users.reset-password');

    Route::post('/users/permintaan-reset/{permintaan}/tolak', [UserController::class, 'tolakPermintaan'])
        ->whereNumber('permintaan')
        ->name('admin.users.permintaan.tolak');

    });


    /*
    |--------------------------------------------------------------------------
    | KAWASAN HUTAN - ADMIN
    |--------------------------------------------------------------------------
    */

    Route::get('/kawasan-hutan', [KawasanHutanController::class, 'adminIndex'])
        ->middleware('bidang:lihat,sarana-prasarana,sarpras-2')
        ->name('admin.kawasan-hutan.index');

    Route::get('/kawasan-hutan/tambah', [KawasanHutanController::class, 'create'])
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.kawasan-hutan.create');

    Route::post('/kawasan-hutan', [KawasanHutanController::class, 'store'])
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.kawasan-hutan.store');

    Route::post('/kawasan-hutan/import', [KawasanHutanController::class, 'import'])
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.kawasan-hutan.import');

    Route::get('/kawasan-hutan/export', [KawasanHutanController::class, 'export'])
        ->middleware('bidang:lihat,sarana-prasarana,sarpras-2')
        ->name('admin.kawasan-hutan.export');

    Route::get('/kawasan-hutan/{kawasanHutan}/edit', [KawasanHutanController::class, 'edit'])
        ->whereNumber('kawasanHutan')
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.kawasan-hutan.edit');

    Route::put('/kawasan-hutan/{kawasanHutan}', [KawasanHutanController::class, 'update'])
        ->whereNumber('kawasanHutan')
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.kawasan-hutan.update');

    Route::delete('/kawasan-hutan/{kawasanHutan}', [KawasanHutanController::class, 'destroy'])
        ->whereNumber('kawasanHutan')
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.kawasan-hutan.destroy');


    /*
    |--------------------------------------------------------------------------
    | LAHAN KRITIS - ADMIN
    |--------------------------------------------------------------------------
    */

    Route::get('/lahan-kritis', [LahanKritisController::class, 'adminIndex'])
        ->middleware('bidang:lihat,sarana-prasarana,sarpras-2')
        ->name('admin.lahan-kritis.index');

    Route::get('/lahan-kritis/tambah', [LahanKritisController::class, 'create'])
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.lahan-kritis.create');

    Route::post('/lahan-kritis', [LahanKritisController::class, 'store'])
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.lahan-kritis.store');

    Route::post('/lahan-kritis/import', [LahanKritisController::class, 'import'])
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.lahan-kritis.import');

    Route::get('/lahan-kritis/export', [LahanKritisController::class, 'export'])
        ->middleware('bidang:lihat,sarana-prasarana,sarpras-2')
        ->name('admin.lahan-kritis.export');

    Route::get('/lahan-kritis/{lahanKriti}/edit', [LahanKritisController::class, 'edit'])
        ->whereNumber('lahanKriti')
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.lahan-kritis.edit');

    Route::put('/lahan-kritis/{lahanKriti}', [LahanKritisController::class, 'update'])
        ->whereNumber('lahanKriti')
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.lahan-kritis.update');

    Route::delete('/lahan-kritis/{lahanKriti}', [LahanKritisController::class, 'destroy'])
        ->whereNumber('lahanKriti')
        ->middleware(['role:admin,petugas', 'bidang:ubah,sarana-prasarana,sarpras-2'])
        ->name('admin.lahan-kritis.destroy');

});