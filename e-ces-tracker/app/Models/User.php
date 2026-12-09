<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'status', 'id_number', 'department'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    const ROLE_SUPER_ADMIN = 0;

    const ROLE_ADMIN = 1;

    public function getRoleNameAttribute()
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_ADMIN => 'Admin',
            default => 'Unknown',
        };
    }

    /**
     * The one role check. Everyone who is not a Super Admin is limited to their own department,
     * so a role added later is scoped by default instead of seeing everything.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    /**
     * Whether this user may see or change a row that belongs to $department.
     */
    public function canAccessDepartment(?string $department): bool
    {
        // A scoped user with no department gets nothing, not the rows that also have no department.
        return $this->isSuperAdmin() || ($this->department !== null && $department === $this->department);
    }

    /**
     * Check if the user is deactivated.
     */
    public function isDeactivated(): bool
    {
        return $this->status === 'inactive';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function surveys()
    {
        return $this->hasMany(Survey::class, 'created_by');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => 'integer',
        ];
    }
}
