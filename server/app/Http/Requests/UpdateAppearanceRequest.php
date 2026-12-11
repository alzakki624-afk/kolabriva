<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppearanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'theme' => ['required', Rule::in(['system', 'light', 'dark'])],
            'strength' => ['required', 'integer', 'between:0,100'],
            'transparency' => ['required', 'integer', 'between:20,90'],
            'blur' => ['required', 'integer', 'between:0,40'],
            'brightness' => ['required', 'integer', 'between:70,130'],
            'saturation' => ['required', 'integer', 'between:100,180'],
            'reducedMotion' => ['required', 'boolean'],
            'sound' => ['required', 'boolean'],
            'notification_tone' => ['sometimes', Rule::in(['crystal', 'pulse', 'bloom'])],
            'notification_volume' => ['sometimes', 'integer', 'between:0,100'],
        ];
    }
}
