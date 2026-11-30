<?php

namespace App\Enums;

enum PanelPermission: string
{
    case Dashboard = 'dashboard';
    case Sales = 'sales';
    case Customers = 'customers';
    case Products = 'products';
    case StockReceipts = 'stock_receipts';
    case Warehouse = 'warehouse';
    case Suppliers = 'suppliers';
    case Expenses = 'expenses';
    case History = 'history';
    case Roles = 'roles';
    case Users = 'users';

    public function label(): string
    {
        return match ($this) {
            self::Dashboard => 'Asosiy panel (Statistika)',
            self::Sales => 'Sotuv paneli va Cheklar',
            self::Customers => 'Mijozlar bazasi',
            self::Products => 'Maxsulotlar paneli',
            self::StockReceipts => 'Kirim paneli',
            self::Warehouse => 'Ombor paneli',
            self::Suppliers => "Ta'minotchilar paneli",
            self::Expenses => "Xarajatlar bo'limi",
            self::History => "Tarix bo'limi (Amallar va arxiv)",
            self::Roles => 'Rollar paneli',
            self::Users => 'Foydalanuvchilar (Userlar) paneli',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Dashboard => '📊',
            self::Sales => '🛒',
            self::Customers => '👥',
            self::Products => '📦',
            self::StockReceipts => '📥',
            self::Warehouse => '🏭',
            self::Suppliers => '🚚',
            self::Expenses => '💸',
            self::History => '🕓',
            self::Roles => '🔐',
            self::Users => '👤',
        };
    }

    /**
     * Ushbu panelda mavjud amallar ro'yxati.
     *
     * @return array<string, string>
     */
    public function availableActions(): array
    {
        return match ($this) {
            self::Dashboard => [
                'view' => "Ko'rish",
            ],
            self::Warehouse => [
                'view' => "Ko'rish",
                'delete' => "O'chirish",
            ],
            self::History => [
                'view' => "Ko'rish",
                'delete' => "O'chirish",
            ],
            default => [
                'view' => "Ko'rish",
                'create' => 'Yaratish',
                'update' => 'Yangilash',
                'delete' => "O'chirish",
            ],
        };
    }

    /**
     * Barcha ruxsat kalitlari.
     *
     * @return list<string>
     */
    public static function allPermissionKeys(): array
    {
        $keys = [];
        foreach (self::cases() as $panel) {
            foreach (array_keys($panel->availableActions()) as $action) {
                $keys[] = "{$panel->value}.{$action}";
            }
        }

        return $keys;
    }

    public static function actionLabel(string $action): string
    {
        return match ($action) {
            'view' => "Ko'rish",
            'create' => 'Yaratish',
            'update' => 'Yangilash',
            'delete' => "O'chirish",
            default => $action,
        };
    }
}
