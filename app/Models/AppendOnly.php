<?php

namespace App\Models;

use LogicException;

/** History tables may gain rows but never change or lose them (NFR-04). */
trait AppendOnly
{
    protected static function bootAppendOnly(): void
    {
        static::updating(fn () => throw new LogicException(static::class.' rows cannot be changed.'));
        static::deleting(fn () => throw new LogicException(static::class.' rows cannot be deleted.'));
    }
}
