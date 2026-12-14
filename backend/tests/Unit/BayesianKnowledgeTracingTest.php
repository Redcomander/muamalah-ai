<?php

namespace Tests\Unit;

use App\Modules\Adaptive\BayesianKnowledgeTracing;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BayesianKnowledgeTracingTest extends TestCase
{
    public function test_master_plan_vectors_and_prior_carry_forward(): void
    {
        $engine = new BayesianKnowledgeTracing;
        $correct = $engine->observe(null, true);
        $incorrect = $engine->observe(null, false);

        self::assertSame(0.20, $correct['prior']);
        self::assertEqualsWithDelta(0.5294117647, $correct['posterior'], 1e-10);
        self::assertEqualsWithDelta(0.5764705882, $correct['nextPrior'], 1e-10);
        self::assertEqualsWithDelta(0.0303030303, $incorrect['posterior'], 1e-10);
        self::assertEqualsWithDelta(0.1272727273, $incorrect['nextPrior'], 1e-10);

        $reconfigured = new BayesianKnowledgeTracing(initial: 0.90, learn: 0.20);
        self::assertSame($correct['nextPrior'], $reconfigured->observe($correct['nextPrior'], false)['prior']);
        self::assertSame(1.0, $engine->observe(1.0, false)['nextPrior']);
    }

    public function test_unassessed_and_starter_threshold_boundaries(): void
    {
        self::assertSame('unassessed', BayesianKnowledgeTracing::starterBand(null));
        self::assertSame('foundation', BayesianKnowledgeTracing::starterBand(0.0));
        self::assertSame('developing', BayesianKnowledgeTracing::starterBand(0.40));
        self::assertSame('proficient', BayesianKnowledgeTracing::starterBand(0.60));
        self::assertSame('mastered', BayesianKnowledgeTracing::starterBand(0.85));
    }

    #[DataProvider('invalidParameters')]
    public function test_rejects_invalid_parameters(array $parameters): void
    {
        $this->expectException(InvalidArgumentException::class);
        new BayesianKnowledgeTracing(...$parameters);
    }

    public static function invalidParameters(): array
    {
        return [
            'nonfinite initial' => [['initial' => NAN]],
            'nonfinite slip' => [['slip' => INF]],
            'out of range learning rate' => [['learn' => -0.1]],
            'zero guess' => [['guess' => 0.0]],
            'guess and slip sum to one' => [['guess' => 0.5, 'slip' => 0.5]],
        ];
    }
}
