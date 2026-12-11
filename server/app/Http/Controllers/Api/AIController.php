<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Services\AIChatService;
use App\Services\TenantContext;
use App\Services\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class AIController extends Controller
{
    public function index(Request $request)
    {
        return AiConversation::where('user_id', $request->user()->id)
            ->with(['messages' => fn ($q) => $q->latest('id')->limit(20)])
            ->orderByDesc('last_message_at')->limit(20)->get();
    }

    public function destroy(Request $request, string $publicId)
    {
        $user = $request->user();
        $lock = Cache::lock('ai-chat:'.$user->id, 15);
        abort_unless($lock->get(), 409, 'Tunggu hingga jawaban selesai sebelum menghapus percakapan.');
        try {
            $deleted = AiConversation::where('public_id', $publicId)->where('user_id', $user->id)->delete();
            abort_unless($deleted, 404);
            AuditTrail::record($user, 'ai.conversation_deleted', $publicId);
            return response()->noContent();
        } finally {
            $lock->release();
        }
    }

    public function chat(Request $request, AIChatService $service, TenantContext $context)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:6000'],
            'conversation_id' => ['nullable', 'uuid'],
        ]);
        $user = $request->user();
        $lock = Cache::lock('ai-chat:'.$user->id, (int) config('services.ai.timeout') + 15);
        abort_unless($lock->get(), 409, 'Tunggu hingga jawaban sebelumnya selesai.');
        try {
            [$conversation, $history] = $context->run($user, function () use ($user, $data) {
                $conversation = isset($data['conversation_id'])
                    ? AiConversation::where('public_id', $data['conversation_id'])->where('user_id', $user->id)->firstOrFail()
                    : AiConversation::create([
                        'public_id' => (string) Str::uuid(), 'tenant_id' => $user->current_tenant_id,
                        'user_id' => $user->id, 'title' => Str::limit($data['message'], 70, ''),
                    ]);
                $history = $conversation->messages()->latest('id')->limit(12)->get(['role', 'content'])->reverse()->values()->all();
                $conversation->messages()->create([
                    'tenant_id' => $user->current_tenant_id, 'user_id' => $user->id,
                    'role' => 'user', 'content' => $data['message'],
                ]);
                $conversation->update(['last_message_at' => now()]);
                return [$conversation, $history];
            });

            // No database transaction or row lock is held while waiting for the provider.
            try {
                $answer = $service->reply($data['message'], $history);
            } catch (Throwable $failure) {
                Log::warning('AI provider unavailable', ['exception' => $failure::class]);
                return response()->json([
                    'message' => 'Layanan AI sedang tidak tersedia. Pesanmu tersimpan di riwayat.',
                    'conversation_id' => $conversation->public_id,
                ], 503);
            }
            $reply = $context->run($user, function () use ($user, $conversation, $answer) {
                $reply = AiMessage::create([
                    'tenant_id' => $user->current_tenant_id, 'user_id' => $user->id, 'conversation_id' => $conversation->id,
                    'role' => 'assistant', 'content' => $answer,
                ]);
                $conversation->update(['last_message_at' => now()]);
                return $reply->only('role', 'content', 'created_at');
            });
            return response()->json(['conversation_id' => $conversation->public_id, 'reply' => $reply]);
        } finally {
            $lock->release();
        }
    }
}
