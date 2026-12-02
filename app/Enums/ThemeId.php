<?php

namespace App\Enums;

enum ThemeId: string
{
    case Vintage = 'vintage';
    case Ledger = 'ledger';
    case Phosphor = 'phosphor';
    case Desktop95 = 'desktop95';
    case Graphite = 'graphite';
    case Synthwave = 'synthwave';
    case Riso = 'riso';
    case Midcentury = 'midcentury';

    public function label(): string
    {
        return match ($this) {
            self::Vintage => 'Kertas Krem / CRT Malam',
            self::Ledger => 'Ledger',
            self::Phosphor => 'Phosphor',
            self::Desktop95 => 'Retro Desktop',
            self::Graphite => 'Graphite',
            self::Synthwave => 'Synthwave',
            self::Riso => 'Riso Print',
            self::Midcentury => 'Midcentury',
        };
    }
}
