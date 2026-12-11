<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

#[Tries(3), Backoff(30, 120)]
class ConfirmGoogleMailbox extends Notification implements ShouldQueueAfterCommit, ShouldBeEncrypted
{
    public function __construct(public readonly string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Konfirmasi alamat untuk daftar dengan Google')
            ->line('Untuk membuat akun Kolabriva dengan akun Google ini, konfirmasi kepemilikan alamat surelmu.')
            ->action('Konfirmasi dan buat akun', $this->url)
            ->line('Buka dalam 10 menit menggunakan browser yang memulai pendaftaran. Abaikan pesan ini jika kamu tidak mendaftar.');
    }
}
