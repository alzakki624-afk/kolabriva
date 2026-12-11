<?php

namespace Tests\Unit;

use App\Infrastructure\Auth\GoogleWebClient;
use PHPUnit\Framework\TestCase;

class GoogleWebClientTest extends TestCase
{
    public function test_download_must_be_a_web_client_with_the_registered_callback(): void
    {
        $callback = 'http://127.0.0.1:8765/auth/google/callback';
        $credentials = ['client_id' => 'fixture.apps.googleusercontent.com', 'client_secret' => 'test-only'];
        $file = tempnam(sys_get_temp_dir(), 'kolabriva-oauth-test-');
        try {
            $client = $credentials + ['redirect_uris' => [$callback]];
            file_put_contents($file, json_encode(['web' => $client], JSON_THROW_ON_ERROR));
            self::assertSame($credentials, GoogleWebClient::fromDownload($file, $callback));
            self::assertSame([], GoogleWebClient::fromDownload($file, $callback.'/other'));

            file_put_contents($file, json_encode(['installed' => $client], JSON_THROW_ON_ERROR));
            self::assertSame([], GoogleWebClient::fromDownload($file, $callback));
        } finally {
            unlink($file);
        }
    }
}
