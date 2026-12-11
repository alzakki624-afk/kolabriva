<?php

namespace App\Exceptions;

use RuntimeException;

class AccountMailUnavailable extends RuntimeException
{
    public const MESSAGE = 'Akunmu sudah tersimpan. Tautan verifikasi belum dapat dikirim. Coba kirim ulang beberapa saat lagi.';
}
