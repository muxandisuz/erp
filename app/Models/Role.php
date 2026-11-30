<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'description',
    'permissions',
    'own_data_only',
])]
class Role extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'own_data_only' => 'boolean',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Ruxsatni tekshirish: ham 'module.action' (masalan 'customers.create'),
     * ham eski 'module' formatini qo'llab-quvvatlaydi.
     */
    public function hasPermission(string $permission): bool
    {
        $perms = $this->permissions ?? [];

        if (in_array($permission, $perms, true)) {
            return true;
        }

        if (str_contains($permission, '.')) {
            [$module, $action] = explode('.', $permission, 2);

            // Eski formatda butun modul yoqilgan bo'lsa barcha amallarga ruxsat bor
            if (in_array($module, $perms, true)) {
                return true;
            }

            // Agar create/update/delete yoqilgan bo'lsa, view avtomatik ruxsat etiladi
            if ($action === 'view') {
                foreach ($perms as $p) {
                    if (str_starts_with((string) $p, $module.'.')) {
                        return true;
                    }
                }
            }

            return false;
        }

        // Agar faqat modul nomi so'ralsa (masalan 'customers'), '.view' yoki har qanday amali borligini tekshiradi
        foreach ($perms as $p) {
            if ($p === $permission || str_starts_with((string) $p, $permission.'.')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Berilgan modul bo'yicha yoqilgan amallar nomlarini qaytaradi.
     *
     * @param  array<string, string>  $availableActions
     * @return list<string>
     */
    public function grantedActionLabels(string $module, array $availableActions): array
    {
        $labels = [];
        foreach ($availableActions as $actionKey => $actionLabel) {
            if ($this->hasPermission("{$module}.{$actionKey}")) {
                $labels[] = $actionLabel;
            }
        }

        return $labels;
    }
}
