<?php

namespace App\Policies;

use App\Models\CollateralV2;
use App\Models\User;

class CollateralV2Policy
{
    public function viewAny(User $u): bool
    {
        return $u->can('view evaluations') || $u->can('create evaluations');
    }

    public function view(User $u, CollateralV2 $c): bool
    {
        return $u->can('view evaluations') || $u->can('create evaluations');
    }

    public function create(User $u): bool
    {
        return $u->can('create evaluations');
    }

    public function update(User $u, CollateralV2 $c): bool
    {
        return ($u->can('update evaluations') || $c->surveyed_by === $u->id)
            && $u->can('create evaluations');
    }

    public function delete(User $u, CollateralV2 $c): bool
    {
        return $u->can('delete evaluations');
    }
}
