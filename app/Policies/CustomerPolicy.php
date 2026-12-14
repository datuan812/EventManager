<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionScope('customers.view', 'ALL');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionScope('customers.create', 'ALL');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->view($user, $customer) && $user->hasPermissionScope('customers.update', 'ALL');
    }

    public function changeStatus(User $user, Customer $customer): bool
    {
        return $this->view($user, $customer) && $user->hasPermissionScope('customers.status', 'ALL');
    }

    public function manageContacts(User $user, Customer $customer): bool
    {
        return $this->view($user, $customer) && $user->hasPermissionScope('customers.manage-contacts', 'ALL');
    }
}
