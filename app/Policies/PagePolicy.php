<?php

namespace App\Policies;

use App\Models\Admin;
use Illuminate\Contracts\Auth\Authenticatable;

class PagePolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $this->allows($user, 'pages.view');
    }

    public function view(Authenticatable $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->allows($user, 'pages.create');
    }

    public function update(Authenticatable $user): bool
    {
        return $this->allows($user, 'pages.update');
    }

    public function delete(Authenticatable $user): bool
    {
        return $this->allows($user, 'pages.delete');
    }

    public function restore(Authenticatable $user): bool
    {
        return $this->allows($user, 'pages.restore');
    }

    public function forceDelete(Authenticatable $user): bool
    {
        return $this->allows($user, 'pages.force-delete');
    }

    public function publish(Authenticatable $user): bool
    {
        return $this->allows($user, 'pages.publish');
    }

    private function allows(Authenticatable $user, string $permission): bool
    {
        return $user instanceof Admin && $user->hasPermission($permission);
    }
}
