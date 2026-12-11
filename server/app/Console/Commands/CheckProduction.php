<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckProduction extends Command
{
    protected $signature = 'kolabriva:check-production';
    protected $description = 'Periksa konfigurasi publik sebelum menerapkan rilis produksi';

    public function handle(): int
    {
        $checks = [
            'Gunakan APP_ENV=production.' => app()->environment('production'),
            'Nonaktifkan APP_DEBUG.' => config('app.debug') === false,
            'Atur APP_URL ke alamat HTTPS aplikasi.' => parse_url(config('app.url'), PHP_URL_SCHEME) === 'https',
            'Aktifkan SESSION_SECURE_COOKIE.' => config('session.secure') === true,
            'Atur MAIL_MAILER=smtp dan host SMTP untuk mengirim surel akun.' =>
                config('mail.default') === 'smtp' && filled(config('mail.mailers.smtp.host')),
            'Atur MAIL_FROM_ADDRESS dengan alamat pengirim proyek.' =>
                filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL) !== false && config('mail.from.address') !== 'noreply@example.id',
        ];
        $errors = array_keys($checks, false, true);
        foreach ($errors as $message) {
            $this->error($message);
        }
        if ($errors) {
            return self::FAILURE;
        }
        $this->info('Konfigurasi alamat publik, sesi, pengirim surel, dan mode produksi sesuai.');
        return self::SUCCESS;
    }
}
