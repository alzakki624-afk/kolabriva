<?php

namespace App\Services;

use Illuminate\Validation\Rule;

final class ProjectInput
{
    public const CATEGORIES = [
        'design' => 'Desain', 'technology' => 'Teknologi', 'business' => 'Bisnis',
        'media' => 'Media', 'research' => 'Riset', 'event' => 'Acara',
        'education' => 'Pendidikan', 'other' => 'Lainnya',
    ];

    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:8', 'max:180'],
            'summary' => ['required', 'string', 'min:20', 'max:500'],
            'description' => ['required', 'string', 'min:40', 'max:10000'],
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'project_type' => ['required', Rule::in(['paid','collaboration','organization','research'])],
            'compensation_type' => ['required', Rule::in(['unpaid','fixed','hourly'])],
            'budget_min' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'budget_max' => ['nullable', 'numeric', 'gte:budget_min', 'max:1000000000'],
            'location_mode' => ['required', Rule::in(['remote','hybrid','on_site'])],
            'location_label' => ['nullable', 'string', 'max:160'],
            'skills' => ['required', 'array', 'min:1', 'max:12'],
            'skills.*' => ['string', 'min:2', 'max:40'],
            'member_limit' => ['required', 'integer', 'min:1', 'max:30'],
            'deadline' => ['nullable', 'date', 'after:today'],
        ];
    }
}
