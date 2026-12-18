<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum SponsorPackage: string implements HasLabel
{
    case Elite = 'elite';
    case Partner = 'partner';
    case Associate = 'associate';

    public function getLabel(): string
    {
        return $this->name;
    }
}
