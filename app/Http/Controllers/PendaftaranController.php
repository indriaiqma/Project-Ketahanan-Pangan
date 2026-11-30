<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VerifikasiPendaftaran;
use App\Notifications\KodeVerifikasiPendaftaranNotification;
use App\Notifications\PendaftaranAkunNotification;
use App\Support\Bidang;
use App\Support\Surel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as AturanPassword;

/**
 * Pendaftaran akun Petugas/Administrator secara mandiri.
 *
 * Alur:
 *  1. Pendaftar mengisi formulir (simpan).
 *  2. Kode OTP 6 digit dikirim ke email pendaftar; data disimpan sementara
 *     (terenkripsi) di tabel verifikasi_pendaftaran.
 *  3. Setelah kode benar (verifikasi), akun dibuat berstatus "menunggu" dan
 *     Administrator diberi tahu. Akun baru bisa dipakai setelah disetujui
 *     Administrator (lihat UserController).
 *
 * Bila pengiriman email belum dikonfigurasi (mis. lingkungan lokal), langkah
 * OTP dilewati dan pendaftaran langsung diteruskan ke Administrator.
 */
class PendaftaranController extends Controller
{
    private const SESI = 'verifikasi_pendaftaran';

    public function form()
    {
        return view('auth.daftar', [
            'opsiPenugasan' => Bidang::opsiPenugasan(),
            'pakaiOtp' => Surel::siap(),
        ]);
    }

    public function simpan(Request $request)
    {
        // Honeypot sederhana: diisi oleh bot, tidak terlihat oleh manusia
        if ($request->filled('situs_web')) {
            return redirect()->route('login')->with('status', 'Pendaftaran berhasil dikirim.');
        }

        $opsi = collect(Bidang::opsiPenugasan())->flatMap(fn ($g) => array_column($g['opsi'], 'nilai'))->all();
        $valid = $request->validate([
            'jenis_akun' => ['required', Rule::in(['petugas', 'admin'])],
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'no_hp' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'jabatan' => 'required|string|max:150',
            // Petugas memilih sub bidang; Administrator berakses penuh sehingga tidak perlu
            'penugasan' => 'exclude_unless:jenis_akun,petugas|required|array|min:1',
            'penugasan.*' => ['string', Rule::in($opsi)],
            // Pengajuan Administrator wajib disertai keterangan untuk diverifikasi
            'catatan' => 'required_if:jenis_akun,admin|nullable|string|min:10|max:255',
            'password' => ['required', 'confirmed', AturanPassword::min(8)->letters()->numbers()],
            'setuju' => 'accepted',
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Gunakan menu masuk atau lupa password.',
            'no_hp.regex' => 'Nomor HP tidak valid. Contoh: 081234567890.',
            'penugasan.required' => 'Pilih minimal satu sub bidang yang Anda ajukan.',
            'catatan.required_if' => 'Pengajuan akun Administrator wajib disertai keterangan (mis. jabatan, NIP, dan alasan).',
            'catatan.min' => 'Keterangan minimal 10 karakter.',
            'setuju.accepted' => 'Centang pernyataan bahwa data yang Anda isi benar.',
        ], [
            'name' => 'nama lengkap', 'no_hp' => 'nomor HP', 'jabatan' => 'jabatan/unit kerja', 'password' => 'password', 'catatan' => 'keterangan',
        ]);

        // Data akun yang akan dibuat; password langsung di-hash, tidak pernah disimpan polos
        $data = [
            'name' => $valid['name'],
            'email' => mb_strtolower($valid['email']),
            'no_hp' => preg_replace('/^(\+62|62)/', '0', $valid['no_hp']),
            'jabatan' => $valid['jabatan'],
            'password' => Hash::make($valid['password']),
            'role' => $valid['jenis_akun'],
            'pengajuan_penugasan' => $valid['jenis_akun'] === 'petugas' ? array_values(array_unique($valid['penugasan'])) : null,
            'catatan_pendaftaran' => $valid['catatan'] ?? null,
        ];

        if (! Surel::siap()) {
            return $this->buatAkun($data);
        }

        // Satu pendaftaran tertunda per email; bersihkan juga data lama yang kedaluwarsa
        VerifikasiPendaftaran::where('email', $data['email'])->delete();
        VerifikasiPendaftaran::where('kedaluwarsa_pada', '<', now()->subDay())->delete();

        $kode = VerifikasiPendaftaran::buatKode();
        $token = VerifikasiPendaftaran::buatToken();
        $verifikasi = VerifikasiPendaftaran::create([
            'token' => VerifikasiPendaftaran::hashToken($token),
            'email' => $data['email'],
            'kode_hash' => VerifikasiPendaftaran::hashKode($kode),
            'data' => $data,
            'dikirim_pada' => now(),
            'kedaluwarsa_pada' => now()->addMinutes(VerifikasiPendaftaran::MASA_BERLAKU),
            'ip' => $request->ip(),
        ]);

        if (! $this->kirimKode($verifikasi, $kode)) {
            $verifikasi->delete();

            return back()->withInput($request->except('password', 'password_confirmation'))->withErrors([
                'email' => 'Kode verifikasi gagal dikirim ke email ini. Pastikan alamat email benar, lalu coba lagi.',
            ]);
        }

        $request->session()->put(self::SESI, $token);

        return redirect()->route('daftar.verifikasi');
    }

    /** Halaman memasukkan kode OTP. */
    public function formVerifikasi(Request $request)
    {
        $verifikasi = $this->ambil($request);
        if (! $verifikasi) {
            return $this->sesiBerakhir($request);
        }

        return view('auth.verifikasi', [
            'verifikasi' => $verifikasi,
            'sisaJeda' => $verifikasi->sisaJedaKirim(),
            'bisaKirimUlang' => $verifikasi->jumlah_kirim < VerifikasiPendaftaran::MAKS_KIRIM,
        ]);
    }

    /** Periksa kode OTP; bila benar, pendaftaran diteruskan ke Administrator. */
    public function verifikasi(Request $request)
    {
        $request->validate(
            ['kode' => ['required', 'regex:/^\s*\d{3}\s*\d{3}\s*$/']],
            ['kode.required' => 'Masukkan kode verifikasi 6 digit.', 'kode.regex' => 'Kode verifikasi terdiri dari 6 angka.']
        );

        $verifikasi = $this->ambil($request);
        if (! $verifikasi) {
            return $this->sesiBerakhir($request);
        }

        if ($verifikasi->kedaluwarsa()) {
            return back()->withErrors(['kode' => 'Kode sudah kedaluwarsa. Tekan "Kirim ulang kode" untuk mendapatkan kode baru.']);
        }

        if (! $verifikasi->cocok(preg_replace('/\D/', '', $request->input('kode')))) {
            $verifikasi->increment('percobaan');
            $sisa = VerifikasiPendaftaran::MAKS_PERCOBAAN - $verifikasi->percobaan;
            if ($sisa <= 0) {
                $verifikasi->delete();
                $request->session()->forget(self::SESI);

                return redirect()->route('daftar')->withErrors([
                    'email' => 'Kode salah terlalu banyak kali. Demi keamanan, silakan isi ulang formulir pendaftaran.',
                ]);
            }

            return back()->withErrors(['kode' => "Kode verifikasi salah. Sisa percobaan: {$sisa} kali."]);
        }

        $data = $verifikasi->data;
        $verifikasi->delete();
        $request->session()->forget(self::SESI);

        // Email bisa saja terdaftar oleh pihak lain selama menunggu verifikasi
        if (User::where('email', $data['email'])->exists()) {
            return redirect()->route('login')->withErrors(['email' => 'Email ini sudah terdaftar. Gunakan menu masuk atau lupa password.']);
        }

        return $this->buatAkun($data, true);
    }

    /** Kirim kode baru (jeda minimal & batas jumlah pengiriman berlaku). */
    public function kirimUlang(Request $request)
    {
        $verifikasi = $this->ambil($request);
        if (! $verifikasi) {
            return $this->sesiBerakhir($request);
        }

        if ($verifikasi->jumlah_kirim >= VerifikasiPendaftaran::MAKS_KIRIM) {
            return back()->withErrors(['kode' => 'Batas pengiriman ulang kode tercapai. Silakan isi ulang formulir pendaftaran.']);
        }
        if ($detik = $verifikasi->sisaJedaKirim()) {
            return back()->withErrors(['kode' => "Tunggu {$detik} detik sebelum meminta kode baru."]);
        }

        $kode = VerifikasiPendaftaran::buatKode();
        $verifikasi->update([
            'kode_hash' => VerifikasiPendaftaran::hashKode($kode),
            'percobaan' => 0,
            'jumlah_kirim' => $verifikasi->jumlah_kirim + 1,
            'dikirim_pada' => now(),
            'kedaluwarsa_pada' => now()->addMinutes(VerifikasiPendaftaran::MASA_BERLAKU),
        ]);

        if (! $this->kirimKode($verifikasi, $kode)) {
            return back()->withErrors(['kode' => 'Kode gagal dikirim. Coba beberapa saat lagi.']);
        }

        return back()->with('status', 'Kode verifikasi baru telah dikirim ke '.$verifikasi->emailSamar().'.');
    }

    /** Batalkan pendaftaran yang belum diverifikasi, kembali ke formulir. */
    public function batal(Request $request)
    {
        $this->ambil($request)?->delete();
        $request->session()->forget(self::SESI);

        return redirect()->route('daftar');
    }

    private function ambil(Request $request): ?VerifikasiPendaftaran
    {
        return VerifikasiPendaftaran::dariToken($request->session()->get(self::SESI));
    }

    private function sesiBerakhir(Request $request)
    {
        $request->session()->forget(self::SESI);

        return redirect()->route('daftar')->withErrors([
            'email' => 'Sesi verifikasi sudah berakhir. Silakan isi kembali formulir pendaftaran.',
        ]);
    }

    private function kirimKode(VerifikasiPendaftaran $verifikasi, string $kode): bool
    {
        try {
            Notification::route('mail', $verifikasi->email)
                ->notify(new KodeVerifikasiPendaftaranNotification($kode, $verifikasi->data['name']));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Email kode verifikasi pendaftaran gagal: '.$e->getMessage());

            return false;
        }
    }

    /** Buat akun berstatus "menunggu" dan beri tahu Administrator. */
    private function buatAkun(array $data, bool $emailTerverifikasi = false)
    {
        $user = User::create($data + ['status_akun' => 'menunggu']);
        if ($emailTerverifikasi) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        // Beri tahu Administrator lewat email bila pengiriman email sudah aktif
        if (Surel::siap()) {
            try {
                Notification::send(User::where('role', 'admin')->where('status_akun', 'aktif')->get(), new PendaftaranAkunNotification('masuk', $user));
            } catch (\Throwable $e) {
                Log::warning('Email pemberitahuan pendaftaran gagal: '.$e->getMessage());
            }
        }

        return redirect()->route('login')->with('status',
            ($emailTerverifikasi ? 'Email berhasil diverifikasi. ' : '')
            .'Pendaftaran berhasil dikirim. Akun Anda akan aktif setelah disetujui Administrator. '
            .(Surel::siap() ? 'Pemberitahuan akan dikirim ke email Anda.' : 'Silakan coba masuk kembali setelah dikonfirmasi Administrator.'));
    }
}
