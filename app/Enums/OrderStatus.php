<?php

namespace App\Enums;

enum OrderStatus: string
{
    case MenungguBayar = 'menunggu_bayar';
    case Lunas = 'lunas';
    case Diproses = 'diproses';
    case SiapKirim = 'siap_kirim';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    /**
     * Human-readable Indonesian status label.
     */
    public function label(): string
    {
        return match ($this) {
            self::MenungguBayar => 'Menunggu Bayar',
            self::Lunas => 'Lunas',
            self::Diproses => 'Diproses / Dipanggang',
            self::SiapKirim => 'Siap Diambil',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Tailwind badge classes for the status pill.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::MenungguBayar => 'bg-amber-100 text-amber-900 border-amber-300',
            self::Lunas => 'bg-red-100 text-red-800 border-red-300',
            self::Diproses => 'bg-sky-100 text-sky-900 border-sky-300',
            self::SiapKirim => 'bg-indigo-100 text-indigo-900 border-indigo-300',
            self::Selesai => 'bg-emerald-100 text-emerald-900 border-emerald-300',
            self::Dibatalkan => 'bg-stone-100 text-stone-700 border-stone-300',
        };
    }

    /**
     * Slot grid color for active orders.
     */
    public function slotColor(): string
    {
        return match ($this) {
            self::MenungguBayar => 'orange',
            self::Lunas, self::SiapKirim, self::Selesai => 'red',
            self::Diproses => 'blue',
            self::Dibatalkan => 'green',
        };
    }

    /**
     * Whether orders in this status count as confirmed revenue.
     */
    public function isRevenueConfirmed(): bool
    {
        return match ($this) {
            self::Lunas, self::Diproses, self::SiapKirim, self::Selesai => true,
            self::MenungguBayar, self::Dibatalkan => false,
        };
    }
}
