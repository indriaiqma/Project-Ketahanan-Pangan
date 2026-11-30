{{-- Verifikasi email pendaftar dengan kode OTP 6 digit sebelum diteruskan ke Administrator --}}
@extends('layouts.auth')

@section('title', 'Verifikasi Email')

@section('aside')
    <h1>Verifikasi Email</h1>
    <p>Satu langkah lagi. Kami perlu memastikan email yang Anda daftarkan benar-benar milik Anda.</p>
    <ul>
        <li><i class="bi bi-check-circle-fill"></i> <span><b>Isi formulir</b> pendaftaran · selesai</span></li>
        <li><i class="bi bi-2-circle-fill"></i> <span><b>Masukkan kode OTP</b> yang dikirim ke email Anda</span></li>
        <li><i class="bi bi-3-circle-fill"></i> <span><b>Administrator memeriksa</b> dan menyetujui pendaftaran</span></li>
    </ul>
@endsection

@section('content')
    <form method="POST" action="{{ route('daftar.verifikasi.batal') }}" class="back-form">
        @csrf
        <button type="submit" class="back top"><i class="bi bi-arrow-left"></i> Ubah data pendaftaran</button>
    </form>

    <div class="otp-ikon"><i class="bi bi-envelope-paper-heart"></i></div>
    <h2>Masukkan Kode Verifikasi</h2>
    <p class="sub">Kami telah mengirim <b>kode 6 digit</b> ke <b>{{ $verifikasi->emailSamar() }}</b>. Kode berlaku {{ \App\Models\VerifikasiPendaftaran::MASA_BERLAKU }} menit.</p>

    @if (session('status'))
        <div class="alert alert-success" role="status" style="margin-bottom:18px">
            <i class="bi bi-check-circle-fill"></i>
            <div>{{ session('status') }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-error" role="alert" style="margin-bottom:18px">
            <i class="bi bi-exclamation-octagon-fill"></i>
            <div>{{ $errors->first() }}</div>
        </div>
    @endif

    <form method="POST" action="{{ route('daftar.verifikasi.cek') }}">
        @csrf
        <div class="field">
            <label for="kode">Kode verifikasi</label>
            <input id="kode" name="kode" class="input otp-input" inputmode="numeric" autocomplete="one-time-code"
                   pattern="\s*\d{3}\s*\d{3}\s*" maxlength="7" placeholder="••••••" required autofocus
                   aria-describedby="kode-bantuan">
            <div class="hint" id="kode-bantuan">Periksa Kotak Masuk, atau folder <b>Spam</b>/<b>Promosi</b> bila belum terlihat.</div>
        </div>
        <button type="submit" class="btn btn-primary btn-block" data-loading="Memverifikasi…"><i class="bi bi-shield-check"></i> Verifikasi &amp; Kirim Pendaftaran</button>
    </form>

    <div class="otp-ulang">
        @if ($bisaKirimUlang)
            <span>Tidak menerima kode?</span>
            <form method="POST" action="{{ route('daftar.verifikasi.ulang') }}">
                @csrf
                <button type="submit" class="link-btn" data-sisa="{{ $sisaJeda }}" @disabled($sisaJeda > 0)>
                    Kirim ulang kode<span class="hitung">{{ $sisaJeda > 0 ? ' ('.$sisaJeda.' dtk)' : '' }}</span>
                </button>
            </form>
        @else
            <span>Batas kirim ulang tercapai. Gunakan <b>Ubah data pendaftaran</b> untuk mengulang.</span>
        @endif
    </div>

    <script>
        // Hitung mundur tombol kirim ulang
        (() => {
            const b = document.querySelector('.otp-ulang [data-sisa]');
            if (!b) return;
            let sisa = parseInt(b.dataset.sisa, 10) || 0;
            const h = b.querySelector('.hitung');
            const t = setInterval(() => {
                sisa -= 1;
                if (sisa <= 0) { clearInterval(t); b.disabled = false; h.textContent = ''; return; }
                h.textContent = ` (${sisa} dtk)`;
            }, 1000);
            if (sisa <= 0) clearInterval(t);
        })();
        // Hanya angka; kirim otomatis saat 6 digit terisi
        (() => {
            const i = document.getElementById('kode');
            i.addEventListener('input', () => {
                i.value = i.value.replace(/\D/g, '').slice(0, 6);
                if (i.value.length === 6 && !i.dataset.terkirim) { i.dataset.terkirim = '1'; i.form.requestSubmit(); }
            });
        })();
    </script>
@endsection
