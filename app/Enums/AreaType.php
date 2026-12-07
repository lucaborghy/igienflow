<?php

namespace App\Enums;

enum AreaType: string
{
    case Office = 'office';
    case Bathroom = 'bathroom';
    case Kitchen = 'kitchen';
    case Stairs = 'stairs';
    case Warehouse = 'warehouse';
    case Outdoor = 'outdoor';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Office => 'Uffici',
            self::Bathroom => 'Bagni',
            self::Kitchen => 'Cucina / area break',
            self::Stairs => 'Scale e corridoi',
            self::Warehouse => 'Magazzino',
            self::Outdoor => 'Esterno',
            self::Other => 'Altro',
        };
    }
}
