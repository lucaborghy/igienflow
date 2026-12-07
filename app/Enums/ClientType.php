<?php

namespace App\Enums;

enum ClientType: string
{
    case Company = 'company';
    case Condominium = 'condominium';
    case PublicBody = 'public_body';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Company => 'Azienda',
            self::Condominium => 'Condominio',
            self::PublicBody => 'Ente pubblico',
            self::Private => 'Privato',
        };
    }
}
