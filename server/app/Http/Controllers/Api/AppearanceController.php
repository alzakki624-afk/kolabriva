<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAppearanceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppearanceController extends Controller
{
    private const SOUND_DEFAULTS = ['notification_tone' => 'crystal', 'notification_volume' => 45];

    public function show(Request $request): JsonResponse
    {
        $stored = DB::table('appearance_preferences')
            ->where('tenant_id', $request->user()->current_tenant_id)
            ->where('user_id', $request->user()->id)
            ->value('preferences');

        return response()->json(['preferences' => $stored ? json_decode($stored, true, flags: JSON_THROW_ON_ERROR) + self::SOUND_DEFAULTS : null]);
    }

    public function update(UpdateAppearanceRequest $request): JsonResponse
    {
        $preferences = $request->validated();
        if (isset($preferences['notification_volume'])) $preferences['notification_volume'] = (int) $preferences['notification_volume'];
        $changes = json_encode($preferences, JSON_THROW_ON_ERROR);
        $row = DB::selectOne(<<<'SQL'
            INSERT INTO appearance_preferences (tenant_id, user_id, preferences) VALUES (?, ?, ?::jsonb || ?::jsonb)
            ON CONFLICT (tenant_id, user_id) DO UPDATE SET preferences = appearance_preferences.preferences || ?::jsonb
            RETURNING preferences
            SQL, [$request->user()->current_tenant_id, $request->user()->id, json_encode(self::SOUND_DEFAULTS), $changes, $changes]);
        return response()->json(['preferences' => json_decode($row->preferences, true, flags: JSON_THROW_ON_ERROR) + self::SOUND_DEFAULTS]);
    }
}
