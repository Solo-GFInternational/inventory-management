<?php

namespace App\Enums;

enum AssetStatus: string
{
    case Available = 'available';
    case Assigned = 'assigned';
    case InRepair = 'in_repair';
    case Lost = 'lost';
    case Retired = 'retired';

    /**
     * Statuses an asset may be placed in when it is handed back to the company.
     *
     * @return list<self>
     */
    public static function returnable(): array
    {
        return [self::Available, self::InRepair, self::Lost, self::Retired];
    }

    /**
     * Statuses that can be set directly on an asset, outside of the assign/return workflow.
     *
     * @return list<self>
     */
    public static function manuallySettable(): array
    {
        return [self::Available, self::InRepair, self::Lost, self::Retired];
    }

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Assigned => 'Assigned',
            self::InRepair => 'In repair',
            self::Lost => 'Lost',
            self::Retired => 'Retired',
        };
    }

    /**
     * Tailwind classes for this status's badge (the site-visit / Filament badge palette).
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Available => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
            self::Assigned => 'bg-sky-100 text-sky-800 ring-sky-200',
            self::InRepair => 'bg-amber-100 text-amber-800 ring-amber-200',
            self::Lost => 'bg-rose-100 text-rose-800 ring-rose-200',
            self::Retired => 'bg-slate-100 text-slate-700 ring-slate-200',
        };
    }
}
