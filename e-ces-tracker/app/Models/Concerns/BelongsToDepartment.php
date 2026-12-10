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
     * Rows the user may see: everything for the CES office, their own department for anyone else.
     * A scoped user with no department sees nothing (a plain where() would turn null into whereNull).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->seesAllDepartments()) {
            return $query;
        }

        return $user->department === null
            ? $query->whereRaw('1 = 0')
            : $query->where('department', $user->department);
    }
}
