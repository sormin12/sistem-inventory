<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'is_active',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function inboundTransactions(): HasMany
    {
        return $this->hasMany(InboundTransaction::class, 'created_by');
    }

    public function outboundRequests(): HasMany
    {
        return $this->hasMany(OutboundTransaction::class, 'requested_by');
    }

    public function outboundApprovals(): HasMany
    {
        return $this->hasMany(OutboundTransaction::class, 'approved_by');
    }

    public function stockOpnamesCreated(): HasMany
    {
        return $this->hasMany(StockOpname::class, 'created_by');
    }

    public function stockOpnamesApproved(): HasMany
    {
        return $this->hasMany(StockOpname::class, 'approved_by');
    }

    public function stockLedgers(): HasMany
    {
        return $this->hasMany(StockLedger::class, 'created_by');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }
}
