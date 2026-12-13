<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Initial = 'initial';
    case Entry = 'entry';
    case Sale = 'sale';
    case Cancellation = 'cancellation';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Stok Awal',
            self::Entry => 'Barang Masuk',
            self::Sale => 'Penjualan',
            self::Cancellation => 'Pembatalan',
        };
    }
}
