<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'login', 'email', 'phone', 'password', 'is_super_admin', 'role_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'is_super_admin' => 'boolean',
            'role_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->role === null) {
            return false;
        }

        return $this->role->hasPermission($permission);
    }

    public function seesOnlyOwnData(): bool
    {
        if ($this->isSuperAdmin()) {
            return false;
        }

        if ($this->role === null) {
            return true;
        }

        return (bool) $this->role->own_data_only;
    }

    public function defaultHomeRoute(): string
    {
        if ($this->hasPermission('dashboard.view')) {
            return route('dashboard');
        }

        $panelRoutes = [
            'sales.view' => 'sales.index',
            'customers.view' => 'customers.index',
            'products.view' => 'products.index',
            'stock_receipts.view' => 'stock-receipts.index',
            'warehouse.view' => 'warehouse.index',
            'suppliers.view' => 'suppliers.index',
            'expenses.view' => 'expenses.index',
            'history.view' => 'history.index',
            'roles.view' => 'roles.index',
            'users.view' => 'users.index',
        ];

        foreach ($panelRoutes as $perm => $routeName) {
            if ($this->hasPermission($perm)) {
                return route($routeName);
            }
        }

        return route('profile.edit');
    }
}
