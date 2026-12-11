<?php

namespace App\Domain\Matching;

final class SkillRanking
{
    public function rank(array $requiredSkills, array $candidates): array
    {
        $required = $this->normalize($requiredSkills);
        $ranked = [];
        foreach ($candidates as $candidate) {
            $matched = array_values(array_intersect($required, $this->normalize($candidate['skills'] ?? [])));
            $skillFit = count($matched) / max(1, count($required));
            $availability = $this->fraction($candidate['availability_score'] ?? 0.5);
            $experience = $this->fraction($candidate['experience_score'] ?? 0.5);
            $ranked[] = [
                'user_id' => $candidate['user_id'],
                'score' => round(55 * $skillFit + 25 * $availability + 20 * $experience, 2),
                'matched_skills' => $matched,
            ];
        }
        usort($ranked, static fn (array $first, array $second): int =>
            ($second['score'] <=> $first['score']) ?: ($first['user_id'] <=> $second['user_id'])
        );

        return $ranked;
    }

    private function normalize(array $skills): array
    {
        return array_values(array_unique(array_map(
            static fn (string $skill): string => mb_strtolower(trim($skill)),
            $skills
        )));
    }

    private function fraction(float $value): float
    {
        return max(0, min(1, $value));
    }
}
