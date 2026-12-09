<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * For models with a `department` column (a school code).
 * Department scoping lives here so every query applies the same rule.
 */
trait BelongsToDepartment
{
    /**
     * Rows the user may see: everything for a Super Admin, their own department for anyone else.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->when(! $user->isSuperAdmin(), fn ($q) => $q->where('department', $user->department));
    }
}
