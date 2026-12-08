<?php

namespace App\Services;

use App\Enums\Level;

/** Suggests a repair priority from the rule in config/mems.php (FR-20). */
class PrioritySuggester
{
    public function suggest(Level $importance, Level $impact, bool $alternativeAvailable): Level
    {
        $score = $importance->points() + $impact->points()
            + ($alternativeAvailable ? 0 : config('mems.priority.no_alternative_points'));

        foreach (config('mems.priority.minimum_score') as $priority => $minimum) {
            if ($score >= $minimum) {
                return Level::from($priority);
            }
        }

        return Level::Low;
    }

    /** @return array<string, string> Suggested priority for each possible impact, used by the review form. */
    public function table(Level $importance, bool $alternativeAvailable): array
    {
        return collect(Level::cases())
            ->mapWithKeys(fn (Level $impact) => [$impact->value => $this->suggest($importance, $impact, $alternativeAvailable)->value])
            ->all();
    }
}
