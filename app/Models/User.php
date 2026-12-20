<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'apple_id',
        'avatar',
        'auth_provider',
        'install_id',
        'device_id',
        'rc_user_id',
        'role',
        'use_case',
        'legacy_id',
        'legacy_token',
        'last_seen_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        // An auth credential for the legacy bridge — never serialise it.
        'legacy_token',
        // Finds this account again after a reinstall (see
        // DeviceAuthController::anonymous), so it is never handed out.
        'device_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        // Translations go with the user through the foreign key's cascade,
        // which fires no model events, so their photos are removed here.
        static::deleting(function (User $user) {
            $user->translations()->where('input_file', 'like', Translation::SCAN_DIR.'/%')
                ->each(fn (Translation $t) => $t->deleteStoredPhoto());
            ScanAttempt::where('user_id', $user->id)->whereNotNull('photo')
                ->each(fn (ScanAttempt $a) => $a->deletePhoto());
        });
    }

    public function translations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Translation::class);
    }

    public function subscription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Subscription::class)->where('entitlement', 'Premium');
    }

    /**
     * Whether this user has an active subscription or trial.
     *
     * A trial counts as premium here: they are entitled to everything until
     * it lapses, and the store tells us when that happens.
     */
    public function isPremium(): bool
    {
        $sub = $this->relationLoaded('subscription')
            ? $this->getRelation('subscription')
            : $this->subscription()->first();

        return $sub !== null && $sub->grantsAccess();
    }

    /**
     * Photo translations left before the paywall.
     *
     * Counted from history rather than a counter, so it cannot drift: every
     * scan that found braille is filed there, by the app or by the OCR host.
     * Empty results are the scans that found nothing, and do not count.
     * Scans the person removed from history (hidden_at) still count.
     *
     * The free scans belong to the phone, not the account: scans made by any
     * account last seen on the same device_id count too. Otherwise signing
     * out of Google, or deleting and reinstalling the app, would mint a fresh
     * account with a fresh set. Accounts from app versions that do not send a
     * device_id are counted on their own, as before.
     */
    public function freeScansLeft(): int
    {
        $used = $this->readScans()->where('onboarding', false)->count();

        return max(0, \App\Support\FreeScans::limit() - $used);
    }

    /**
     * Scans that found braille, by this account and every other account of
     * the same phone (so reinstalling is not a way to more free scans).
     */
    public function readScans(): \Illuminate\Database\Eloquent\Builder
    {
        $owners = [$this->id];
        if (!empty($this->device_id)) {
            $owners = static::where('device_id', $this->device_id)
                ->pluck('id')->push($this->id)->unique()->all();
        }

        return Translation::whereIn('user_id', $owners)
            ->whereNotNull('result')
            ->whereRaw("TRIM(result) <> ''");
    }

    public function isAnonymous(): bool
    {
        return $this->auth_provider === 'anonymous';
    }
}
