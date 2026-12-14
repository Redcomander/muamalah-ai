<?php

namespace App\Modules\Adaptive;

use InvalidArgumentException;

final readonly class BayesianKnowledgeTracing
{
    public const STARTER_VERSION = 'bkt-v1-provisional';

    public function __construct(
        private float $initial = 0.20,
        private float $learn = 0.10,
        private float $guess = 0.20,
        private float $slip = 0.10,
    ) {
        self::validateProbability($initial);
        self::validateProbability($learn);
        if (! is_finite($guess) || ! is_finite($slip)
            || $guess <= 0 || $slip <= 0 || $guess + $slip >= 1) {
            throw new InvalidArgumentException('Guess and slip must be positive and sum to less than one.');
        }
    }

    /** @return array{prior: float, posterior: float, nextPrior: float} */
    public function observe(?float $previous, bool $correct): array
    {
        $prior = $previous ?? $this->initial;
        self::validateProbability($prior);

        $mastered = $prior * ($correct ? 1 - $this->slip : $this->slip);
        $unmastered = (1 - $prior) * ($correct ? $this->guess : 1 - $this->guess);
        $posterior = $mastered / ($mastered + $unmastered);

        return [
            'prior' => $prior,
            'posterior' => $posterior,
            'nextPrior' => $posterior + (1 - $posterior) * $this->learn,
        ];
    }

    public static function starterBand(?float $estimate): string
    {
        if ($estimate === null) {
            return 'unassessed';
        }

        self::validateProbability($estimate);

        return match (true) {
            $estimate < 0.40 => 'foundation',
            $estimate < 0.60 => 'developing',
            $estimate < 0.85 => 'proficient',
            default => 'mastered',
        };
    }

    private static function validateProbability(float $value): void
    {
        if (! is_finite($value) || $value < 0 || $value > 1) {
            throw new InvalidArgumentException('Probability must be finite and between zero and one.');
        }
    }
}
