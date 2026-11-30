<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\HasActivityLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasActivityLog, HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $guarded = ['id'];

    protected $logName = 'pengguna';

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    const STATUS = [
        0 => 'Belum Terverifikasi',
        1 => 'Terverifikasi',
    ];

    const STATUS_APPROVAL_PENDING = 'pending';
    const STATUS_APPROVAL_APPROVED = 'approved';
    const STATUS_APPROVAL_REJECTED = 'rejected';
    const STATUS_APPROVAL_BLOCKED = 'blocked';

    const STATUS_APPROVAL_LABELS = [
        self::STATUS_APPROVAL_PENDING => 'Menunggu Persetujuan',
        self::STATUS_APPROVAL_APPROVED => 'Disetujui',
        self::STATUS_APPROVAL_REJECTED => 'Ditolak',
        self::STATUS_APPROVAL_BLOCKED => 'Diblokir',
    ];

    public function approver()
    {
        return $this->belongsTo(self::class, 'approved_by');
    }

    public function rejector()
    {
        return $this->belongsTo(self::class, 'rejected_by');
    }

    const GENDER = [
        'LAKI_LAKI' => 1,
        'PEREMPUAN' => 2,
    ];

    public function role()
    {
        return $this->belongsTo(MsRole::class, 'role_id');
    }

    public function companyProfile()
    {
        return $this->hasOne(CompanyProfile::class, 'user_id');
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getPermissionsList(): array
    {
        if (! $this->role) {
            return [];
        }

        if ($this->relationLoaded('role') && $this->role->relationLoaded('permissions')) {
            return $this->role->permissions->pluck('code')->values()->toArray();
        }

        return $this->role->permissions()->pluck('code')->toArray();
    }

    public function getPermissionsAttribute(): array
    {
        return $this->getPermissionsList();
    }

    public function getJWTCustomClaims()
    {
        return [
            'role' => $this->role?->code,
            'permissions' => $this->getPermissionsList(),
        ];
    }

    public function getStatusApprovalLabelAttribute(): string
    {
        return self::STATUS_APPROVAL_LABELS[$this->approval_status] ?? '-';
    }
}
