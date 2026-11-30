<?php

namespace App\Notifications;

use App\Models\VerifikasiPendaftaran;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/** Email berisi kode OTP untuk memverifikasi email pendaftar akun. */
class KodeVerifikasiPendaftaranNotification extends Notification
{
    public function __construct(public string $kode, public string $nama)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $kotak = new HtmlString(
            '<div style="margin:8px 0 18px;padding:18px 12px;text-align:center;background:#f2faf5;border:1px solid #cfe9da;border-radius:10px">'
            .'<div style="font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:#1a7a4c;font-weight:700;margin-bottom:6px">Kode Verifikasi</div>'
            .'<div style="font-size:34px;font-weight:800;letter-spacing:.32em;color:#0b3b24;font-family:Consolas,Menlo,monospace">'.e($this->kode).'</div>'
            .'</div>'
        );

        return (new MailMessage)
            ->subject('Kode Verifikasi Pendaftaran · SIKP Malang Selatan')
            ->greeting('Halo, '.$this->nama)
            ->line('Gunakan kode berikut untuk memverifikasi email pendaftaran akun Anda di Sistem Informasi Ketahanan Pangan Malang Selatan.')
            ->line($kotak)
            ->line('Kode berlaku selama '.VerifikasiPendaftaran::MASA_BERLAKU.' menit. Jangan berikan kode ini kepada siapa pun, termasuk petugas Bakorwil.')
            ->line('Jika Anda tidak merasa mendaftar, abaikan email ini. Tidak ada akun yang dibuat tanpa kode ini.')
            ->salutation('Salam, Bakorwil III Malang');
    }
}
