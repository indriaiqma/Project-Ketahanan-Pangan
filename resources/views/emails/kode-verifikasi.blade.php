{{--
    Email kode OTP pendaftaran. Sengaja dibuat sederhana agar masuk Kotak Masuk:
    tanpa tautan, logo ditanam langsung (CID) alih-alih diambil dari domain luar,
    dan ada versi teks yang sepadan (emails/kode-verifikasi-teks).
--}}
@php
    $logo = public_path('images/logo-bakorwil.png');
    $srcLogo = is_file($logo) ? $message->embed($logo) : config('mail.logo_url');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>Kode verifikasi SIKP Malang Selatan</title>
</head>
<body style="margin:0;padding:0;background:#f3f6f4;font-family:'Segoe UI',Arial,Helvetica,sans-serif;color:#1b2a22;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f6f4;">
<tr>
<td align="center" style="padding:28px 14px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border:1px solid #dfe7e2;border-radius:12px;">
        <tr>
            <td style="padding:26px 30px 6px;">
                <img src="{{ $srcLogo }}" width="180" alt="Bakorwil III Malang" style="display:block;width:180px;max-width:100%;height:auto;border:0;">
            </td>
        </tr>
        <tr>
            <td style="padding:14px 30px 4px;font-size:15px;line-height:1.6;">
                <p style="margin:0 0 12px;">Halo {{ $nama }},</p>
                <p style="margin:0 0 16px;">Berikut kode verifikasi untuk pendaftaran akun Anda di Sistem Informasi Ketahanan Pangan (SIKP) Malang Selatan:</p>
            </td>
        </tr>
        <tr>
            <td align="center" style="padding:0 30px;">
                <div style="background:#f2faf5;border:1px solid #cfe9da;border-radius:10px;padding:16px 10px;font-size:32px;font-weight:700;letter-spacing:8px;color:#0b3b24;font-family:Consolas,Menlo,'Courier New',monospace;">{{ $kode }}</div>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 30px 24px;font-size:14px;line-height:1.6;color:#3d4d44;">
                <p style="margin:0 0 10px;">Masukkan kode ini di halaman pendaftaran. Kode berlaku {{ $menit }} menit dan hanya untuk Anda; jangan berikan kepada siapa pun.</p>
                <p style="margin:0;">Jika Anda tidak sedang mendaftar, abaikan email ini. Tidak ada akun yang dibuat tanpa kode ini.</p>
            </td>
        </tr>
        <tr>
            <td style="padding:14px 30px 22px;border-top:1px solid #eef2ef;font-size:12px;line-height:1.6;color:#6b7a72;">
                Bakorwil III Malang, Pemerintah Provinsi Jawa Timur<br>
                Email ini dikirim karena ada pendaftaran akun dengan alamat {{ $email }}.
            </td>
        </tr>
    </table>
</td>
</tr>
</table>
</body>
</html>
