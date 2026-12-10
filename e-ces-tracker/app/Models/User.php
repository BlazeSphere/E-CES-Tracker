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

    /** CES office staff: works across every school, but cannot manage users or read the audit log. */
    const ROLE_CES_STAFF = 2;

    const ROLES = [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN, self::ROLE_CES_STAFF];

    public function getRoleNameAttribute()
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_CES_STAFF => 'CES Staff',
            default => 'Unknown',
        };
    }

    /**
     * The head of CES: the only role that manages users, reads the audit log and permanently deletes.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isCesStaff(): bool
    {
        return $this->role === self::ROLE_CES_STAFF;
    }

    /**
     * The CES office (Super Admin and CES Staff) works across every school. Everyone else is
     * limited to their own department, so a role added later is scoped by default.
     */
    public function seesAllDepartments(): bool
    {
        return $this->isSuperAdmin() || $this->isCesStaff();
    }

    /**
     * Whether this user may see or change a row that belongs to $department.
     */
    public function canAccessDepartment(?string $department): bool
    {
        // A scoped user with no department gets nothing, not the rows that also have no department.
        return $this->seesAllDepartments() || ($this->department !== null && $department === $this->department);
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
