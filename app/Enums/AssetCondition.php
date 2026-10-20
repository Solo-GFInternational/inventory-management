<?php

namespace App\Enums;

enum AssetCondition: string
{
    case New = 'new';
    case Good = 'good';
    case Fair = 'fair';
    case Damaged = 'damaged';
    case Faulty = 'faulty';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
