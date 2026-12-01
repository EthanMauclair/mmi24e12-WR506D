<?php

namespace App\Enum;

enum ModeAjout: string
{
    case SCAN_IMAGE = 'SCAN_IMAGE';
    case SCAN_CODE_BARRES = 'SCAN_CODE_BARRES';
    case MANUEL = 'MANUEL';

    /**
     * Libellé français, qui sert de clé de traduction (translations/referentiels.*.yaml).
     */
    public function label(): string
    {
        return match ($this) {
            self::SCAN_IMAGE       => 'Scan photo',
            self::SCAN_CODE_BARRES => 'Scan code-barres',
            self::MANUEL           => 'Saisie manuelle',
        };
    }

    /**
     * @return list<string>
     */
    public static function valeurs(): array
    {
        return array_map(static fn (self $cas) => $cas->value, self::cases());
    }
}
