<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Components\Dashboard\TrendChart;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class TrendChartTest extends TestCase
{
    private function chart(array $values, ?float $limit = null, int $minutes = 60): TrendChart
    {
        $start = Carbon::create(2026, 12, 13, 8);
        $times = collect($values)->keys()->map(fn (int $i): Carbon => $start->copy()->addMinutes($i));

        return new TrendChart(collect($values), $times, 'test', $limit, $minutes);
    }

    public function test_nice_step_rounds_to_1_2_2_5_5_10(): void
    {
        $this->assertSame(1.0, TrendChart::niceStep(0.9));
        $this->assertSame(20.0, TrendChart::niceStep(13.0));
        $this->assertSame(2.5, TrendChart::niceStep(2.2));
        $this->assertSame(50.0, TrendChart::niceStep(31.0));
        $this->assertSame(10.0, TrendChart::niceStep(7.5));
    }

    public function test_axis_starts_at_zero_and_covers_the_threshold(): void
    {
        $ticks = $this->chart([10.0, 40.0, 25.0], limit: 80.0)->yTicks();

        $this->assertSame('0', $ticks[0]['label']);
        $this->assertSame('80', end($ticks)['label']);
        $this->assertGreaterThan(end($ticks)['y'], $ticks[0]['y'], 'Higher values are drawn higher up.');
    }

    public function test_line_is_straight_segments_through_each_point(): void
    {
        $chart = $this->chart([0.0, 100.0, 0.0]);

        $this->assertSame(
            "M0,{$chart->y(0.0)} L500,{$chart->y(100.0)} L1000,{$chart->y(0.0)}",
            $chart->linePath(),
        );
    }

    public function test_single_value_draws_without_area_or_division_by_zero(): void
    {
        $chart = $this->chart([5.0]);

        $this->assertStringEndsWith(' h0', $chart->linePath());
        $this->assertSame('', $chart->areaPath());
        $this->assertCount(1, $chart->xLabels());
    }

    public function test_time_labels_are_capped_to_six(): void
    {
        $chart = $this->chart(array_fill(0, 120, 1.0), minutes: 2880);

        $labels = $chart->xLabels();
        $this->assertCount(6, $labels);
        $this->assertSame('13/12 08:00', $labels[0]['label']);
        $this->assertSame('13/12 09:59', end($labels)['label']);
    }

    public function test_stops_turn_red_with_a_hard_edge_at_each_crossing(): void
    {
        $values = collect([10.0, 20.0, 30.0, 90.0, 30.0, 20.0, 10.0]);
        $times = $values->map(fn () => Carbon::now());

        $above = (new TrendChart($values, $times, 'a', 80.0, breachSide: 'above'))->stops();
        // Red from crossing (47.2%) to crossing (52.8%), no fade around it.
        $this->assertSame([false, true, true, false], array_column($above, 'bad'));
        $this->assertEqualsWithDelta([47.222, 47.222, 52.778, 52.778], array_column($above, 'offset'), 0.01);

        // Two runs at the edges.
        $below = (new TrendChart($values, $times, 'b', 15.0, breachSide: 'below'))->stops();
        $this->assertSame([false, true, true, false, false, true, true, false], array_column($below, 'bad'));
        $this->assertEqualsWithDelta([0, 0, 8.333, 8.333, 91.667, 91.667, 100, 100], array_column($below, 'offset'), 0.01);

        $calm = [['offset' => 0.0, 'bad' => false], ['offset' => 100.0, 'bad' => false]];
        $this->assertSame($calm, (new TrendChart($values, $times, 'c', 80.0))->stops(), 'No side, no red.');
        $this->assertSame($calm, (new TrendChart($values, $times, 'd', 95.0, breachSide: 'above'))->stops());
    }

    public function test_points_describe_each_sample_for_the_hover_card(): void
    {
        $times = collect([Carbon::create(2026, 12, 13, 8, 0, 5), Carbon::create(2026, 12, 13, 8, 0, 10)]);
        $chart = new TrendChart(collect([50.0, 90.0]), $times, 'p', 80.0, minutes: 15, breachSide: 'above', unit: '%');

        [$first, $second] = $chart->points();

        $this->assertSame(['left' => 0.0, 'time' => '13/12/2026 08:00:05', 'value' => '50 %', 'bad' => false, 'status' => 'Dalam batas'],
            array_diff_key($first, ['top' => 0]));
        $this->assertSame(['left' => 100.0, 'value' => '90 %', 'bad' => true, 'status' => 'Di atas batas'],
            array_intersect_key($second, array_flip(['left', 'value', 'bad', 'status'])));
        $this->assertLessThan($first['top'], $second['top'], 'Higher values sit higher in the plot.');
        $this->assertSame('', (new TrendChart(collect([1.0]), $times, 'q'))->points()[0]['status'], 'No threshold, no status.');
    }
}
