<?php

namespace App\Infrastructure\Auth;

final class GoogleWebClient
{
    public static function fromDownload(string $path, string $callback): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        $document = file_get_contents($path, false, null, 0, 32768);
        $client = json_decode((string) $document, true, 8)['web'] ?? null;
        if (!is_array($client)
            || !is_string($client['client_id'] ?? null)
            || !str_ends_with($client['client_id'], '.apps.googleusercontent.com')
            || !is_string($client['client_secret'] ?? null)
            || trim($client['client_secret']) === ''
            || !is_array($client['redirect_uris'] ?? null)
            || !in_array($callback, $client['redirect_uris'], true)) {
            return [];
        }

        return ['client_id' => $client['client_id'], 'client_secret' => $client['client_secret']];
    }
}
