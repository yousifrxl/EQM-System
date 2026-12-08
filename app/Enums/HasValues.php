<?php

namespace App\Enums;

trait HasValues
{
    /** @return list<string> Values for enum columns and validation. */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Text shown to users: "UnderMaintenance" becomes "Under maintenance". */
    public function label(): string
    {
        return ucfirst(strtolower(preg_replace('/(?<!^)[A-Z]/', ' $0', $this->value)));
    }
}
