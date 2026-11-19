<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'education_system',
        'level',
        'school',
        'city',
        'preferred_lang',
        'is_suspended',
        'suspended_at',
        'suspension_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at'      => 'datetime',
            'password'          => 'hashed',
            'is_suspended'      => 'boolean',
        ];
    }

    // ── Relationships ──────────────────────────────────────────────────────────

    public function aiConversations(): HasMany
    {
        return $this->hasMany(AIConversation::class);
    }

    public function topicMastery(): HasMany
    {
        return $this->hasMany(StudentTopicMastery::class);
    }

    public function examSessions(): HasMany
    {
        return $this->hasMany(ExamSession::class);
    }

    public function revisionPlan(): HasMany
    {
        return $this->hasMany(RevisionPlanItem::class);
    }

    // ── Computed helpers ───────────────────────────────────────────────────────

    public function getInitialsAttribute(): string
    {
        return collect(explode(' ', $this->name))
            ->map(fn ($w) => strtoupper($w[0] ?? ''))
            ->take(2)
            ->join('');
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isAcademicAdmin(): bool
    {
        return $this->hasRole('academic_admin');
    }

    public function isStudent(): bool
    {
        return $this->hasRole('student');
    }
}
