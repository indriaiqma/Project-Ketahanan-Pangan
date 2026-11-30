<?php

namespace App\Notifications;

use App\Models\VerifikasiPendaftaran;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Symfony\Component\Mime\Email;

/**
 * Email berisi kode OTP untuk memverifikasi email pendaftar akun.
 *
 * Dibuat sesederhana email OTP pada umumnya supaya Gmail menaruhnya di Kotak
 * Masuk: subjek diawali kode, tanpa tautan ke domain luar, logo ditanam (CID),
 * dan versi teks yang sepadan dengan versi HTML.
 */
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
        $email = $notifiable->routes['mail'] ?? ($notifiable->email ?? '');

        return (new MailMessage)
            ->subject("{$this->kode} adalah kode verifikasi SIKP Malang Selatan Anda")
            ->replyTo(config('mail.from.address'), config('mail.from.name'))
            ->view(['html' => 'emails.kode-verifikasi', 'text' => 'emails.kode-verifikasi-teks'], [
                'kode' => $this->kode,
                'nama' => $this->nama,
                'email' => $email,
                'menit' => VerifikasiPendaftaran::MASA_BERLAKU,
            ])
            // Setiap kode email tersendiri (tidak digabung jadi satu percakapan di Gmail)
            ->withSymfonyMessage(fn (Email $m) => $m->getHeaders()->addTextHeader('X-Entity-Ref-ID', bin2hex(random_bytes(8))));
    }
}
