<?php

namespace App\Enums;

trait HasValues
{
    /** @return list<string> Values for enum columns and validation. */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<string, string> Value => label, for select boxes. */
    public static function options(): array
    {
        return array_combine(self::values(), array_map(fn (self $case) => $case->label(), self::cases()));
    }

    /** Text shown to users: "UnderMaintenance" becomes "Under maintenance". */
    public function label(): string
    {
        return ucfirst(strtolower(preg_replace('/(?<!^)[A-Z]/', ' $0', $this->value)));
    }
}
