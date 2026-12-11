<?php

namespace App\Http\Controllers\Api;

use App\Domain\Admin\CampusModules;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserConnection;
use App\Models\UserNotification;
use App\Models\PortfolioRecord;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class PeopleController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $query = User::query()->with('profile')->whereHas('profile')->unblockedFor($me)
            ->where('current_tenant_id', $me->current_tenant_id)
            ->where('id', '!=', $me->id)
            ->whereNotNull('email_verified_at')
            ->where('is_suspended', false);

        $request->validate([
            'q' => ['nullable','string','max:80'], 'per_page' => ['nullable','integer','between:1,30'],
            'skill' => ['nullable','string','max:40'],
            'interest' => ['nullable','string','max:60'], 'study_program' => ['nullable','string','max:140'],
            'faculty' => ['nullable','string','max:140'], 'min_hours' => ['nullable','integer','between:0,168'],
        ]);
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'ilike', "%{$term}%")
                    ->orWhereHas('profile', fn ($profile) => $profile->where('faculty', 'ilike', "%{$term}%")
                        ->orWhere('study_program', 'ilike', "%{$term}%")
                        ->orWhere('bio', 'ilike', "%{$term}%")
                        ->orWhereRaw("EXISTS (SELECT FROM jsonb_array_elements_text(skills || interests) tag WHERE tag ILIKE ?)", ["%{$term}%"]));
            });
        }
        if ($request->filled('skill')) {
            $skill = trim((string) $request->query('skill'));
            $query->whereHas('profile', fn ($profile) => $profile->whereRaw('EXISTS (SELECT FROM jsonb_array_elements_text(skills) s WHERE s ILIKE ?)', [$skill]));
        }
        foreach (['faculty','study_program'] as $field) {
            if ($request->filled($field)) $query->whereHas('profile', fn ($p) => $p->where($field, 'ilike', '%'.$request->query($field).'%'));
        }
        if ($request->filled('interest')) $query->whereHas('profile', fn ($p) => $p->whereRaw('EXISTS (SELECT FROM jsonb_array_elements_text(interests) i WHERE i ILIKE ?)', [$request->query('interest')]));
        if ($request->filled('min_hours')) $query->whereHas('profile', fn ($p) => $p->whereRaw("CAST(availability->>'hours_per_week' AS integer) >= ?", [$request->integer('min_hours')]));

        return $query->orderBy('name')->orderBy('id')->limit($request->integer('per_page', 30))->get(['id', 'name'])->values();
    }

    public function connect(Request $request, int $userId)
    {
        $me = $request->user();
        abort_if($me->id === $userId, 422, 'Kamu tidak dapat mengirim permintaan ke diri sendiri.');
        $me->lockPair($userId);
        $target = User::query()->where('id', $userId)->unblockedFor($me)->where('current_tenant_id', $me->current_tenant_id)
            ->whereNotNull('email_verified_at')->where('is_suspended', false)->whereHas('profile')->firstOrFail();

        $existing = UserConnection::query()->where(function ($q) use ($me, $target) {
            $q->where('requester_id', $me->id)->where('addressee_id', $target->id);
        })->orWhere(function ($q) use ($me, $target) {
            $q->where('requester_id', $target->id)->where('addressee_id', $me->id);
        })->first();
        if ($existing) return response()->json(['message' => 'Permintaan atau koneksi sudah ada.'], 409);

        try {
            DB::transaction(function () use ($me, $target) {
                $connection = UserConnection::create([
                    'tenant_id' => $me->current_tenant_id,
                    'requester_id' => $me->id,
                    'addressee_id' => $target->id,
                    'status' => 'pending',
                ]);
                UserNotification::deliver([
                    'tenant_id' => $me->current_tenant_id,
                    'user_id' => $target->id,
                    'type' => 'connection_request',
                    'title' => 'Permintaan koneksi baru',
                    'body' => $me->name.' ingin terhubung denganmu.',
                    'data' => ['connection_id' => $connection->id, 'actor_id' => $me->id],
                ]);
            });
        } catch (QueryException $exception) {
            // The expression index also blocks reversed duplicate pairs under concurrent requests.
            if (($exception->errorInfo[0] ?? null) === '23505') {
                return response()->json(['message' => 'Permintaan atau koneksi sudah ada.'], 409);
            }
            throw $exception;
        }

        return response()->json(['message' => 'Permintaan koneksi dikirim.'], 201);
    }

    public function accept(Request $request, int $connectionId)
    {
        DB::transaction(function () use ($request, $connectionId) {
            $connection = UserConnection::query()->whereKey($connectionId)
                ->where('addressee_id', $request->user()->id)
                ->where('status', 'pending')->lockForUpdate()->firstOrFail();
            $connection->update(['status' => 'accepted']);
            UserNotification::deliver([
                'tenant_id' => $connection->tenant_id,
                'user_id' => $connection->requester_id,
                'type' => 'connection_accepted',
                'title' => 'Permintaan koneksi diterima',
                'body' => $request->user()->name.' menerima permintaan koneksimu.',
                'data' => ['connection_id' => $connection->id, 'actor_id' => $request->user()->id],
            ]);
        });
        return response()->json(['message' => 'Koneksi diterima.']);
    }

    public function connections(Request $request)
    {
        return UserConnection::query()->whereIn('status', ['pending', 'accepted'])
            ->where(fn ($q) => $q->where('requester_id', $request->user()->id)->orWhere('addressee_id', $request->user()->id))
            ->with(['requester:id,name', 'requester.profile', 'addressee:id,name', 'addressee.profile'])->latest()->limit(100)->get();
    }

    public function disconnect(Request $request, int $connectionId)
    {
        $userId = $request->user()->id;
        $deleted = UserConnection::whereKey($connectionId)
            ->where(fn ($q) => $q->where('requester_id', $userId)->orWhere('addressee_id', $userId))->delete();
        abort_unless($deleted, 404);
        return response()->noContent();
    }

    public function show(Request $request, int $userId, CampusModules $modules)
    {
        $me = $request->user();
        $person = User::with('profile')->where(fn ($q) => $q->whereHas('profile')
            ->orWhereIn('id',UserConnection::where('status','accepted')->where('requester_id',$me->id)->select('addressee_id'))
            ->orWhereIn('id',UserConnection::where('status','accepted')->where('addressee_id',$me->id)->select('requester_id')))
            ->unblockedFor($me)
            ->where('current_tenant_id', $me->current_tenant_id)->whereNotNull('email_verified_at')
            ->where('is_suspended', false)->findOrFail($userId, ['id','name']);
        $audiences = $userId === $me->id ? ['tenant'] : ['tenant','connections'];
        $portfolio = $modules->allows($me,['portfolio'])
            ? PortfolioRecord::where('user_id', $userId)->whereIn('visibility', $audiences)->latest()->limit(20)
                ->get(['public_id','title','description','skills','verification_status','evidence_url'])
            : collect();
        return response()->json($person->toArray() + ['portfolio' => $portfolio]);
    }
}
