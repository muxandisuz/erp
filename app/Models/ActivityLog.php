<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

#[Fillable([
    'user_id',
    'user_name',
    'module',
    'action',
    'description',
    'details',
    'ip_address',
])]
class ActivityLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Tizimdagi amalni Tarix jadvaliga yozib qo'yish.
     *
     * @param  array<string, mixed>  $details
     */
    public static function record(string $module, string $action, string $description, array $details = []): self
    {
        /** @var User|null $user */
        $user = Auth::user();

        return self::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Tizim',
            'module' => $module,
            'action' => $action,
            'description' => $description,
            'details' => $details !== [] ? $details : null,
            'ip_address' => request()?->ip(),
        ]);
    }

    /**
     * @return list<string>
     */
    public static function modules(): array
    {
        return [
            'Sotuvlar',
            'Kirimlar',
            'Ombor',
            'Maxsulotlar',
            'Mijozlar',
            "Ta'minotchilar",
            'Xarajatlar',
            'Rollar',
            'Foydalanuvchilar',
            'Avtorizatsiya',
        ];
    }
}
