<?php

namespace App\Services;

use App\Domain\Matching\SkillRanking;
use App\Infrastructure\Matching\RustMatcher;

class MatchingService
{
    public function __construct(
        private readonly RustMatcher $matcher,
        private readonly SkillRanking $fallback,
    ) {
    }

    public function rank(array $requiredSkills, array $candidates): array
    {
        return $this->matcher->rank($requiredSkills, $candidates)
            ?? $this->fallback->rank($requiredSkills, $candidates);
    }
}
