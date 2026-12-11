<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use App\Models\UserProfile;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $items = UserNotification::query()->where('user_id', $request->user()->id)->latest()->limit(50)->get();
        $actors = $items->pluck('data.actor_id')->filter()->unique();
        $profiles = $actors->isEmpty() ? collect() : UserProfile::whereIn('user_id', $actors)
            ->get(['user_id', 'avatar_url'])->keyBy('user_id');

        return $items->each(function (UserNotification $item) use ($profiles) {
            $item->setAttribute('actor_avatar_url', $profiles->get($item->data['actor_id'] ?? null)?->avatar_url);
        });
    }

    public function markRead(Request $request, int $id)
    {
        $notification = UserNotification::query()->where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
        $notification->update(['read_at' => now()]);
        return response()->json(['message' => 'Notifikasi ditandai sudah dibaca.']);
    }

    public function markAllRead(Request $request)
    {
        UserNotification::query()->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        return response()->json(['message' => 'Semua notifikasi sudah dibaca.']);
    }
}
