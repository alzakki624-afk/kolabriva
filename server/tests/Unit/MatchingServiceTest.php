<?php

namespace Tests\Unit;

use App\Services\MatchingService;
use Tests\TestCase;

class MatchingServiceTest extends TestCase
{
    public function test_fallback_matcher_ranks_skill_overlap_first(): void
    {
        config(['services.matcher.url' => '', 'services.matcher.key' => '']);

        $matches = app(MatchingService::class)->rank(
            ['Laravel', 'Figma'],
            [
                ['user_id' => 21, 'skills' => ['Excel'], 'availability_score' => 0.5, 'experience_score' => 0.5],
                ['user_id' => 12, 'skills' => ['Laravel', 'Figma'], 'availability_score' => 0.5, 'experience_score' => 0.5],
            ],
        );

        $this->assertSame(12, $matches[0]['user_id']);
        $this->assertSame(['laravel', 'figma'], $matches[0]['matched_skills']);
        $this->assertGreaterThan($matches[1]['score'], $matches[0]['score']);
    }
}
