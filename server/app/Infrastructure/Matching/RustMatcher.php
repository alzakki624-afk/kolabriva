<?php

namespace App\Infrastructure\Matching;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class RustMatcher
{
    public function rank(array $requiredSkills, array $candidates): ?array
    {
        $url = config('services.matcher.url');
        $key = config('services.matcher.key');
        if (!$url || !$key) {
            return null;
        }

        try {
            $matches = Http::baseUrl(rtrim($url, '/'))
                ->withHeaders(['X-Service-Key' => $key])
                ->acceptJson()
                ->asJson()
                ->connectTimeout(1)
                ->timeout(3)
                ->post('/v1/match', ['required_skills' => $requiredSkills, 'candidates' => $candidates])
                ->throw()
                ->json('matches');

            return is_array($matches) && array_is_list($matches) ? $matches : null;
        } catch (ConnectionException|RequestException $error) {
            Log::warning('Matcher unavailable', ['error_type' => $error::class]);

            return null;
        }
    }
}
