<?php

namespace App;

enum UserRole: string
{
    case Pembeli = 'pembeli';
    case Staf = 'staf';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::Pembeli => 'Pelanggan',
            self::Staf => 'Staf',
            self::Owner => 'Pemilik warung',
        };
    }
}
