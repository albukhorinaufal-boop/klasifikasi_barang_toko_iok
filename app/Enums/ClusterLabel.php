<?php

namespace App\Enums;

enum ClusterLabel: string
{
    case Fast = 'Fast Moving';
    case Medium = 'Medium Moving';
    case Slow = 'Slow Moving';

    public function displayName(): string
    {
        return match ($this) {
            self::Fast => 'Laris',
            self::Medium => 'Sedang',
            self::Slow => 'Kurang Laris',
        };
    }

    public function advice(): string
    {
        return match ($this) {
            self::Fast => 'Jaga stok jangan sampai habis.',
            self::Medium => 'Beli seperlunya.',
            self::Slow => 'Tahan dulu pembelian.',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Fast => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Medium => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Slow => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }
}
