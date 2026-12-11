<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class FeatureSchema
{
    public static function fields(array $fields): array
    {
        Validator::make(['fields' => $fields], [
            'fields' => ['array','list','max:16'], 'fields.*' => ['array:key,label,type,required,options'],
            'fields.*.key' => ['required','string','regex:/^[a-z][a-z0-9_]{0,39}$/D','distinct:strict',Rule::notIn(['constructor','prototype','to_string'])],
            'fields.*.label' => ['required','string','max:80'],
            'fields.*.type' => ['required',Rule::in(['text','textarea','number','date','checkbox','select'])],
            'fields.*.required' => ['required','boolean'], 'fields.*.options' => ['sometimes','array','list','max:30'],
            'fields.*.options.*' => ['required','string','max:100'],
        ])->validate();
        foreach ($fields as $i => &$field) {
            $field['required'] = (bool) $field['required'];
            $options = $field['options'] ?? [];
            if ($field['type'] === 'select' && (!$options || count(array_unique($options)) !== count($options))) {
                throw ValidationException::withMessages(["fields.$i.options" => 'Tambahkan pilihan yang berbeda untuk kolom ini.']);
            }
            if ($field['type'] !== 'select') unset($field['options']);
        }
        return $fields;
    }

    public static function compatible(array $before, array $after): bool
    {
        $old = array_column($before, null, 'key');
        $new = array_column($after, null, 'key');
        foreach ($old as $key => $f) {
            if (!isset($new[$key]) || $f['type'] !== $new[$key]['type'] ||
                array_diff($f['options'] ?? [], $new[$key]['options'] ?? [])) return false;
        }
        foreach ($new as $key => $f) {
            if ($f['required'] && !($old[$key]['required'] ?? false)) return false;
        }
        return true;
    }

    public static function values(array $fields, array $values): array
    {
        $rules = ['values' => ['present','array']];
        if (array_diff(array_keys($values), array_column($fields,'key'))) {
            throw ValidationException::withMessages(['values' => 'Formulir memuat kolom yang tidak terdaftar.']);
        }
        foreach ($fields as $field) {
            $rules['values.'.$field['key']] = [
                $field['required'] ? 'required' : 'nullable',
                ...match ($field['type']) {
                    'text' => ['string','max:255'], 'textarea' => ['string','max:4000'],
                    'number' => ['numeric','between:-999999999999,999999999999'], 'date' => ['date_format:Y-m-d'],
                    'checkbox' => ['boolean'], 'select' => ['string',Rule::in($field['options'])],
                },
            ];
        }
        Validator::make(['values' => $values], $rules)->validate();
        foreach ($fields as $field) {
            $key = $field['key'];
            if (!isset($values[$key])) continue;
            if ($field['type'] === 'number') $values[$key] = (float) $values[$key];
            if ($field['type'] === 'checkbox') $values[$key] = (bool) $values[$key];
        }
        return $values;
    }
}
