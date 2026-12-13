<?php

declare(strict_types=1);

namespace App\View\Components\Dashboard;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * Full-size trend chart: a straight-segment line with area fill, a "nice" y axis,
 * time labels and the threshold as a dashed line. The plot is an SVG that
 * stretches to its box (preserveAspectRatio none); axis labels are HTML
 * placed by percentage, so text keeps its size at any width.
 */
class TrendChart extends Component
{
    public const WIDTH = 1000;

    public const HEIGHT = 300;

    /** Head- and footroom so the line at the extremes is not clipped. */
    private const TOP = 8;

    private const BOTTOM = 8;

    public int $width = self::WIDTH;

    public int $height = self::HEIGHT;

    private float $floor;

    private float $ceiling;

    private float $step;

    /**
     * @param  Collection<int, float>  $values
     * @param  Collection<int, Carbon>  $times
     */
    public function __construct(
        public Collection $values,
        public Collection $times,
        public string $id,
        public ?float $limit = null,
        public int $minutes = 60,
        /** 'above' or 'below': which side of the limit breaches; null shades nothing. */
        public ?string $breachSide = null,
        public string $unit = '',
    ) {
        $this->values = $values->values()->map(fn ($value): float => (float) $value);
        $all = $this->values->when($limit !== null, fn (Collection $v) => $v->concat([$limit]));

        $low = min(0.0, (float) ($all->min() ?? 0));
        $high = (float) ($all->max() ?? 1);
        $high = $high > $low ? $high : $low + 1;

        $this->step = self::niceStep(($high - $low) / 4);
        $this->floor = floor($low / $this->step) * $this->step;
        $this->ceiling = ceil($high / $this->step) * $this->step;
    }

    public static function niceStep(float $raw): float
    {
        $magnitude = 10 ** floor(log10($raw));
        $fraction = $raw / $magnitude;

        $nice = match (true) {
            $fraction <= 1 => 1,
            $fraction <= 2 => 2,
            $fraction <= 2.5 => 2.5,
            $fraction <= 5 => 5,
            default => 10,
        };

        return $nice * $magnitude;
    }

    public function x(int $index): float
    {
        $count = $this->values->count();

        return round($count <= 1 ? self::WIDTH / 2 : $index * self::WIDTH / ($count - 1), 1);
    }

    public function y(float $value): float
    {
        $plot = self::HEIGHT - self::TOP - self::BOTTOM;

        return round(self::TOP + $plot - ($value - $this->floor) / ($this->ceiling - $this->floor) * $plot, 1);
    }

    public function bottom(): int
    {
        return self::HEIGHT - self::BOTTOM;
    }

    /** Vertical position as a percentage of the plot box, for HTML labels. */
    public function top(float $value): float
    {
        return round($this->y($value) / self::HEIGHT * 100, 2);
    }

    /**
     * Horizontal colour stops for the line and area. Every stretch where the
     * line is past the limit (from crossing to crossing) is red, with a hard
     * edge: each crossing gets a series-colour stop and a red stop at the same
     * offset.
     *
     * @return array<int, array{offset: float, bad: bool}>
     */
    public function stops(): array
    {
        $calm = [['offset' => 0.0, 'bad' => false], ['offset' => 100.0, 'bad' => false]];
        $runs = $this->breachRuns();

        if ($runs === []) {
            return $calm;
        }

        $stops = [];

        foreach ($runs as [$start, $end]) {
            $stops[] = ['offset' => round($start, 3), 'bad' => false];
            $stops[] = ['offset' => round($start, 3), 'bad' => true];
            $stops[] = ['offset' => round($end, 3), 'bad' => true];
            $stops[] = ['offset' => round($end, 3), 'bad' => false];
        }

        return $stops;
    }

    /**
     * Where the line is past the limit, as [start, end] offsets in percent,
     * measured from crossing to crossing.
     *
     * @return array<int, array{0: float, 1: float}>
     */
    private function breachRuns(): array
    {
        $values = $this->values->all();
        $count = count($values);
        $at = fn (float $index): float => $count === 1 ? 50.0 : $index / ($count - 1) * 100;
        $crossing = function (int $i) use ($values): float {
            $span = $values[$i + 1] - $values[$i];

            return $i + ($span == 0 ? 0.5 : max(0.0, min(1.0, ($this->limit - $values[$i]) / $span)));
        };

        $runs = [];
        $start = null;

        foreach ($values as $i => $value) {
            $bad = $this->breaches($value);
            $nextBad = isset($values[$i + 1]) ? $this->breaches($values[$i + 1]) : null;

            if ($bad && $start === null) {
                $start = $i === 0 ? $at(0) : $at($crossing($i - 1));
            }

            if ($bad && $nextBad !== true) {
                $runs[] = [$start, $nextBad === null ? $at($i) : $at($crossing($i))];
                $start = null;
            }
        }

        return $runs;
    }

    /** Visual hint only; the verdict itself comes from the threshold's own operator. */
    private function breaches(float $value): bool
    {
        return match (true) {
            $this->limit === null => false,
            $this->breachSide === 'above' => $value > $this->limit,
            $this->breachSide === 'below' => $value < $this->limit,
            default => false,
        };
    }

    /** Straight segments through every point: the line shows the samples as they are. */
    public function linePath(): string
    {
        return $this->values
            ->map(fn (float $value, int $i): string => ($i === 0 ? 'M' : 'L').$this->x($i).','.$this->y($value))
            ->implode(' ')
            // A lone sample still shows: a zero-length segment drawn with the round line cap.
            .($this->values->count() === 1 ? ' h0' : '');
    }

    public function areaPath(): string
    {
        if ($this->values->count() < 2) {
            return '';
        }

        $last = $this->x($this->values->count() - 1);

        return $this->linePath()." L{$last},{$this->bottom()} L{$this->x(0)},{$this->bottom()} Z";
    }

    /**
     * @return array<int, array{y: float, top: float, label: string}>
     */
    public function yTicks(): array
    {
        $ticks = [];

        for ($value = $this->floor; $value <= $this->ceiling + $this->step / 2; $value += $this->step) {
            $ticks[] = ['y' => $this->y($value), 'top' => $this->top($value), 'label' => self::format($value)];
        }

        return $ticks;
    }

    /**
     * Up to six evenly spread time labels.
     *
     * @return array<int, array{x: float, left: float, label: string}>
     */
    public function xLabels(): array
    {
        $count = min($this->values->count(), $this->times->count());

        if ($count === 0) {
            return [];
        }

        $slots = min(6, $count);
        $indexes = $slots === 1
            ? [0]
            : array_unique(array_map(fn (int $k): int => (int) round($k * ($count - 1) / ($slots - 1)), range(0, $slots - 1)));

        return array_map(fn (int $i): array => [
            'x' => $this->x($i),
            'left' => round($this->x($i) / self::WIDTH * 100, 2),
            'label' => $this->timeLabel($i),
        ], array_values($indexes));
    }

    /**
     * One entry per sample for the hover card: where it sits (percent of the
     * plot) and what it says, all formatted here so the browser only places it.
     *
     * @return array<int, array{left: float, top: float, time: string, value: string, bad: bool, status: string}>
     */
    public function points(): array
    {
        // Raw samples (short ranges) are seconds apart; longer ranges are per-minute averages.
        $format = $this->minutes <= 15 ? 'd/m/Y H:i:s' : 'd/m/Y H:i';
        $count = $this->values->count();

        return $this->values->map(function (float $value, int $i) use ($format, $count): array {
            $time = $this->times->get($i);
            $bad = $this->breaches($value);

            return [
                'left' => $count === 1 ? 50.0 : round($i / ($count - 1) * 100, 3),
                'top' => $this->top($value),
                'time' => $time === null ? '' : Carbon::parse($time)->format($format),
                'value' => trim(self::format($value).' '.$this->unit),
                'bad' => $bad,
                'status' => match (true) {
                    $bad => $this->breachSide === 'below' ? 'Di bawah batas' : 'Di atas batas',
                    $this->limit !== null && $this->breachSide !== null => 'Dalam batas',
                    default => '',
                },
            ];
        })->all();
    }

    private function timeLabel(int $index): string
    {
        $time = $this->times->get($index);

        if ($time === null) {
            return '';
        }

        return Carbon::parse($time)->format($this->minutes > 1440 ? 'd/m H:i' : 'H:i');
    }

    public static function format(float $value): string
    {
        if (abs($value) >= 10000) {
            return rtrim(rtrim(number_format($value / 1000, 1, '.', ''), '0'), '.').'k';
        }

        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    public function render(): View
    {
        return view('components.dashboard.trend-chart');
    }
}
