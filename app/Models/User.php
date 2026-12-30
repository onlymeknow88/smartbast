<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'otp',
        'otp_expires_at',
        'is_active',
        'is_login',
        'last_login_at',
        'DeptId',
        'approval_token',
        'otp_token',
        'failed_login_count',
        'last_failed_login_at',
        'mfa_enabled',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'otp',
        'otp_expires_at',
        'otp_token',
        'approval_token',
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
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'otp' => 'string',
        ];
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    /**
     * Check if user has a specific role by slug.
     */
    public function hasRole(string $slug): bool
    {
        return $this->roles->contains('slug', $slug);
    }

    /**
     * Get the primary type for login routing: 'vendor', 'system-admin', or 'demo'.
     */
    public function getLoginType(): string
    {
        if ($this->roles->contains('slug', 'vendor')) {
            return 'vendor';
        }
        if ($this->roles->contains('slug', 'system-admin')) {
            return 'system-admin';
        }
        return 'demo';
    }

    /**
     * Check if the user has a specific permission on a menu.
     * Returns true if ANY of the user's roles has the permission.
     */
    public function hasPermission(string $menuName, string $action = 'can_view'): bool
    {
        return $this->roles()
            ->whereHas('permissions', function ($q) use ($menuName, $action) {
                $q->whereHas('menu', fn($mq) => $mq->where('name', $menuName))
                  ->where($action, true);
            })
            ->exists();
    }
}
