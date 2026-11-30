<?php

namespace App\Enums;

enum Region: string
{
    case TashkentCity = 'Toshkent shahri';
    case TashkentRegion = 'Toshkent viloyati';
    case Andijan = 'Andijon viloyati';
    case Bukhara = 'Buxoro viloyati';
    case Fergana = "Farg'ona viloyati";
    case Jizzakh = 'Jizzax viloyati';
    case Khorezm = 'Xorazm viloyati';
    case Namangan = 'Namangan viloyati';
    case Navoi = 'Navoiy viloyati';
    case Kashkadarya = 'Qashqadaryo viloyati';
    case Karakalpakstan = "Qoraqalpog'iston Respublikasi";
    case Samarkand = 'Samarqand viloyati';
    case Syrdarya = 'Sirdaryo viloyati';
    case Surkhandarya = 'Surxondaryo viloyati';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $region): string => $region->value, self::cases());
    }
}
