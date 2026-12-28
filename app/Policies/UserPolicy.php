<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Dealer;
use App\Models\User;

class UserPolicy
{
    public function reviewDealerRegistrations(User $actor): bool
    {
        return $actor->can('viewAny', Dealer::class);
    }

    public function overrideStaffApproval(User $actor, User $target): bool
    {
        return $this->reviewDealerRegistrations($actor) && $target->role === UserRole::Sales
            && $target->dealer_id !== null && $actor->id !== $target->id;
    }

    public function remindStaffManager(User $actor, User $target): bool
    {
        if (! $this->overrideStaffApproval($actor, $target) || $target->status !== UserStatus::Pending
            || ! $target->dealer?->is_active) {
            return false;
        }

        $manager = $target->dealer->manager;

        return $manager?->status === UserStatus::Active && filter_var($manager->email, FILTER_VALIDATE_EMAIL);
    }

    public function manageStaff(User $actor, User $target): bool
    {
        return $actor->id !== $target->id && $actor->role === UserRole::Dealer && $actor->status === UserStatus::Active
            && $target->role === UserRole::Sales && $actor->dealer_id !== null && $actor->dealer_id === $target->dealer_id;
    }

    public function reviewRegistration(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }
        if ($target->role === UserRole::Sales) {
            return $this->manageStaff($actor, $target);
        }

        return $target->role === UserRole::Dealer && $target->dealer !== null && $actor->can('update', $target->dealer);
    }

    public function viewAny(User $admin): bool
    {
        return $admin->role === UserRole::Admin && $admin->status === UserStatus::Active;
    }

    public function view(User $admin, User $sales): bool
    {
        return $sales->role === UserRole::Sales && ($this->viewAny($admin)
            || ($admin->role === UserRole::Dealer && $admin->status === UserStatus::Active
                && $admin->dealer_id !== null && $admin->dealer_id === $sales->dealer_id));
    }

    public function moderate(User $admin, User $sales): bool
    {
        return $this->viewAny($admin) && $sales->role === UserRole::Sales;
    }

    public function update(User $admin, User $sales): bool
    {
        return $this->moderate($admin, $sales);
    }
}
