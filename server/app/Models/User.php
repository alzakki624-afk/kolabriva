<?php

namespace App\Models;

use App\Exceptions\AccountMailUnavailable;
use App\Notifications\ResetAccountPassword;
use App\Notifications\VerifyAccountEmail;
use Exception;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, MustVerifyEmailTrait;

    protected $fillable = [
        'name', 'email', 'password', 'google_id', 'current_tenant_id', 'is_suspended',
    ];

    protected $hidden = ['password', 'remember_token', 'google_id'];
    protected $appends = ['avatar_url', 'faculty', 'study_program', 'semester', 'bio', 'skills', 'interests'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime', 'password' => 'hashed', 'is_suspended' => 'boolean',
        ];
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->sendAccountMail(new VerifyAccountEmail());
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->sendAccountMail(new ResetAccountPassword($token));
    }

    private function sendAccountMail(Notification $notification): void
    {
        try {
            $this->notify($notification);
        } catch (Exception $error) {
            // Transport debug output can contain envelope addresses or reset links.
            Log::warning('auth.mail_unavailable', ['notification' => $notification::class, 'exception' => $error::class]);
            throw new AccountMailUnavailable();
        }
    }

    // Tenant scoping is enforced by PostgreSQL RLS on user_profiles; keeping the relation unfiltered also makes whereHas/eager loading consistent.
    public function profile() { return $this->hasOne(UserProfile::class); }
    protected function avatarUrl(): Attribute { return Attribute::get(fn () => $this->relationLoaded('profile') ? $this->profile?->avatar_url : null); }
    protected function faculty(): Attribute { return Attribute::get(fn () => $this->relationLoaded('profile') ? $this->profile?->faculty : null); }
    protected function studyProgram(): Attribute { return Attribute::get(fn () => $this->relationLoaded('profile') ? $this->profile?->study_program : null); }
    protected function semester(): Attribute { return Attribute::get(fn () => $this->relationLoaded('profile') ? $this->profile?->semester : null); }
    protected function bio(): Attribute { return Attribute::get(fn () => $this->relationLoaded('profile') ? $this->profile?->bio : null); }
    protected function skills(): Attribute { return Attribute::get(fn () => $this->relationLoaded('profile') ? ($this->profile?->skills ?? []) : []); }
    protected function interests(): Attribute { return Attribute::get(fn () => $this->relationLoaded('profile') ? ($this->profile?->interests ?? []) : []); }
    public function tenantMemberships() { return $this->hasMany(TenantMembership::class); }
    public function canModerate(): bool
    {
        return $this->tenantMemberships()->where('tenant_id', $this->current_tenant_id)->where('status', 'active')
            ->whereIn('role', ['moderator','campus_admin'])->exists();
    }

    public function canAdminister(): bool
    {
        return !$this->is_suspended && $this->tenantMemberships()->where('tenant_id', $this->current_tenant_id)
            ->where('status', 'active')->where('role', 'site_admin')->exists();
    }

    public function scopeUnblockedFor(Builder $query, User $viewer): Builder
    {
        return $query->whereRaw('NOT kolabriva_membership_removed(users.current_tenant_id, users.id)')
            ->whereNotExists(fn ($blocks) => $blocks->selectRaw('1')->from('user_blocks')
            ->where('tenant_id', $viewer->current_tenant_id)
            ->where(fn ($pair) => $pair
                ->where(fn ($outgoing) => $outgoing->where('blocker_id', $viewer->id)->whereColumn('blocked_id', 'users.id'))
                ->orWhere(fn ($incoming) => $incoming->where('blocked_id', $viewer->id)->whereColumn('blocker_id', 'users.id'))));
    }

    public function lockPair(int $otherId): void
    {
        $ids = [(int) $this->id, $otherId];
        sort($ids, SORT_NUMERIC);
        DB::select("SELECT pg_advisory_xact_lock(hashtext('kolabriva:people'), hashtext(?))", [implode(':', $ids)]);
    }
    public function projects() { return $this->hasMany(Project::class, 'owner_id'); }
    public function portfolioRecords() { return $this->hasMany(PortfolioRecord::class); }
    public function connectionsSent() { return $this->hasMany(UserConnection::class, 'requester_id'); }
    public function connectionsReceived() { return $this->hasMany(UserConnection::class, 'addressee_id'); }
}
