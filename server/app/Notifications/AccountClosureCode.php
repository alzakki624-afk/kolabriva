<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountClosureCode extends Notification
{
    public function __construct(public readonly string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Konfirmasi permintaan penutupan akun Kolabriva')
            ->greeting('Konfirmasi penutupan akun')
            ->line('Masukkan kode ini pada halaman Tutup akun di sesi Kolabriva yang mengirim permintaan.')
            ->line($this->code)
            ->line('Kode berlaku 10 menit. Hanya masukkan jika kamu sendiri ingin menutup akun. Abaikan pesan ini bila kamu tidak meminta penutupan.');
    }
}
