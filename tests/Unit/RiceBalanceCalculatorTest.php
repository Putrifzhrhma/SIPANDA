<?php

namespace Tests\Unit;

use App\Services\JenksClassifier;
use App\Services\RiceBalanceCalculatorService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class RiceBalanceCalculatorTest extends TestCase
{
    private RiceBalanceCalculatorService $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new RiceBalanceCalculatorService;
    }

    public function test_br01_to_br05_2025_aggregate_values_match_srs_baseline(): void
    {
        $metrics = $this->calculator->computeMetrics(3252627.27, 9522900, 79.20, 0.5748);

        $this->assertEqualsWithDelta(1869610.15, $metrics['produksi_beras_ton'], 0.02);
        $this->assertEqualsWithDelta(754213.68, $metrics['kebutuhan_ton'], 0.02);
        $this->assertEqualsWithDelta(1115396.47, $metrics['neraca_ton'], 0.05);
        $this->assertEqualsWithDelta(2.48, $metrics['rasio'], 0.01);
        $this->assertSame(3, $metrics['kelas_p5']);
        $this->assertFalse($metrics['is_deficit']);
    }

    public function test_p5_manual_thresholds_enforce_boundary_at_one(): void
    {
        $this->assertSame(1, $this->calculator->classifyP5(0.02));
        $this->assertSame(1, $this->calculator->classifyP5(0.9999));
        $this->assertSame(2, $this->calculator->classifyP5(1.0));
        $this->assertSame(2, $this->calculator->classifyP5(1.4999));
        $this->assertSame(3, $this->calculator->classifyP5(1.5));
        $this->assertSame(3, $this->calculator->classifyP5(2.9999));
        $this->assertSame(4, $this->calculator->classifyP5(3.0));
        $this->assertSame(4, $this->calculator->classifyP5(5.9999));
        $this->assertSame(5, $this->calculator->classifyP5(6.0));
        $this->assertSame(5, $this->calculator->classifyP5(10.38));
    }

    public function test_zero_consumption_throws_controlled_validation_error(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator->computeMetrics(1000.0, 100000, 0.0, 0.5748);
    }

    public function test_zero_population_handles_zero_need_without_division_by_zero(): void
    {
        $metrics = $this->calculator->computeMetrics(1000.0, 0, 79.20, 0.5748);
        $this->assertNull($metrics['rasio']);
        $this->assertSame('INVALID_KEBUTUHAN_NOL', $metrics['status_neraca']);
    }

    public function test_negative_production_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator->computeMetrics(-10.0, 10000, 79.20, 0.5748);
    }

    public function test_jenks_classifier_produces_five_ordered_classes(): void
    {
        $vals = [5.69, 7.17, 7.33, 7.36, 7.67, 8.17, 8.38, 8.48, 8.54, 9.09, 9.53, 10.16, 10.93, 11.70, 12.98];
        $classes = JenksClassifier::classify($vals, 5);

        $this->assertCount(5, $classes);
        $this->assertSame(5.69, $classes[0]['min']);
        $this->assertSame(12.98, $classes[4]['max']);
        $this->assertSame(1, JenksClassifier::assignClass(5.69, $classes));
        $this->assertSame(5, JenksClassifier::assignClass(12.98, $classes));
    }
}
