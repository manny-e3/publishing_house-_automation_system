<?php

namespace App\Enums;

enum PublishingModel: string
{
    case Traditional = 'traditional';
    case HybridOsisi = 'hybrid_osisi';

    public function label(): string
    {
        return match ($this) {
            self::Traditional => 'Traditional Publishing',
            self::HybridOsisi => 'Osisi Hybrid Model',
        };
    }

    public function imprint(): string
    {
        return match ($this) {
            self::Traditional => 'Griots Lounge Imprint',
            self::HybridOsisi => 'Osisi Imprint',
        };
    }

    public function imprintWithModel(): string
    {
        return match ($this) {
            self::Traditional => 'Griots Lounge Imprint (Traditional)',
            self::HybridOsisi => 'Osisi Imprint (Hybrid)',
        };
    }
}

