<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Enums\ActionStatus;
use App\Enums\MetricKey;
use App\Enums\ThresholdOperator;
use App\Models\ActionLog;
use App\Models\PendingAction;
use App\Models\Project;
use App\Models\Threshold;
use App\Services\Monitoring\MetricSeriesService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Dashboard')]
#[Lazy]
class HealthDashboard extends Component
{
    /**
     * Selectable ranges in minutes. The two short ranges keep the raw
     * five-second samples, the longer ones aggregate per minute.
     */
    public const RANGES = [
        5 => '5m',
        15 => '15m',
        60 => '1j',
        360 => '6j',
        1440 => '24j',
        2880 => '48j',
    ];

    public const DEFAULT_RANGE = 1440;

    #[Url]
    public int $minutes = self::DEFAULT_RANGE;

    public function mount(): void
    {
        $this->setRange($this->minutes);
    }

    public function setRange(int $minutes): void
    {
        $this->minutes = array_key_exists($minutes, self::RANGES) ? $minutes : self::DEFAULT_RANGE;
    }

    #[Computed]
    public function project(): ?Project
    {
        return Project::find(session('active_project_id'));
    }

    /**
     * @return Collection<int, Threshold>
     */
    #[Computed]
    public function thresholds(): Collection
    {
        return $this->project?->thresholds()->orderBy('key')->get() ?? collect();
    }

    /**
     * The metric series per key, used by the chart panels.
     *
     * @return Collection<string, array<string, mixed>>
     */
    #[Computed]
    public function series(): Collection
    {
        if ($this->project === null) {
            return collect();
        }

        return app(MetricSeriesService::class)->series($this->project, $this->minutes);
    }

    /**
     * Every collected metric with its chart data and threshold verdict, in the
     * MetricKey order: feeds the stat cards, the trend tabs and the health card.
     *
     * @return Collection<string, array<string, mixed>>
     */
    #[Computed]
    public function trends(): Collection
    {
        $series = $this->series;
        $limits = $this->thresholds->where('enabled', true)->groupBy('key');
        $order = array_flip(MetricKey::values());

        return $series
            ->sortBy(fn (array $entry, string $key): int => $order[$key] ?? PHP_INT_MAX)
            ->map(function (array $entry, string $key) use ($limits): array {
                $metricKey = MetricKey::tryFrom($key);
                $thresholds = $limits->get($key, collect());
                $breaches = fn (float $value): bool => $thresholds->contains(
                    fn (Threshold $threshold): bool => $threshold->isBreachedBy($value)
                );
                $values = $entry['values'];
                $breachedBy = $thresholds->first(fn (Threshold $threshold): bool => $threshold->isBreachedBy((float) $entry['latest']));

                // The line drawn on the chart: the tightest upper limit, else the tightest lower one.
                $upper = $thresholds->filter(fn (Threshold $t): bool => in_array($t->operator, [ThresholdOperator::Gt, ThresholdOperator::Gte], true));
                $lower = $thresholds->filter(fn (Threshold $t): bool => in_array($t->operator, [ThresholdOperator::Lt, ThresholdOperator::Lte], true));
                [$limit, $breachSide] = match (true) {
                    $upper->isNotEmpty() => [$upper->min('value'), 'above'],
                    $lower->isNotEmpty() => [$lower->max('value'), 'below'],
                    // = and ≠ have no side to shade.
                    default => [$thresholds->min('value'), null],
                };

                return $entry + [
                    'label' => $metricKey?->displayName() ?? $key,
                    'unit' => $metricKey?->unit() ?? '',
                    'warns' => $metricKey?->higherIsWorse() ?? true,
                    'delta' => (float) $entry['latest'] - (float) $values->first(),
                    'limit' => $limit,
                    'breach_side' => $breachSide,
                    'breached' => $breachedBy !== null,
                    'rule' => $breachedBy === null
                        ? null
                        : $breachedBy->operator->symbol().' '.self::formatNumber($breachedBy->value),
                    // Share of the range spent within every enabled threshold; null without one.
                    'within_pct' => $thresholds->isEmpty() || $values->isEmpty()
                        ? null
                        : round(100 * $values->reject($breaches)->count() / $values->count()),
                ];
            });
    }

    /**
     * Mean of the per-metric "within threshold" shares; null when no metric
     * with data has an enabled threshold.
     */
    #[Computed]
    public function healthScore(): ?int
    {
        $shares = $this->trends->pluck('within_pct')->filter(fn (?float $pct): bool => $pct !== null);

        return $shares->isEmpty() ? null : (int) round($shares->avg());
    }

    /**
     * The question the "Tanya agen" button pre-fills in the chat: which metrics
     * breached, their latest value and the rule they broke.
     */
    #[Computed]
    public function breachQuestion(): ?string
    {
        $breached = $this->trends->filter(fn (array $trend): bool => $trend['breached']);

        if ($this->project === null || $breached->isEmpty()) {
            return null;
        }

        // One line: the chat composer is a single-line input.
        $metrics = $breached->map(fn (array $trend): string => sprintf(
            '%s = %s %s (threshold %s)',
            $trend['label'],
            self::formatNumber((float) $trend['latest']),
            $trend['unit'],
            $trend['rule'],
        ))->values()->implode('; ');

        return "Di project {$this->project->name} ({$this->project->driver->value}) metrik ini melewati threshold: {$metrics}. "
            .'Apa kemungkinan penyebabnya dan langkah apa yang disarankan? Periksa dengan tool diagnostik dan ringkasan metrik.';
    }

    private static function formatNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * Where the numbers come from: live collection or a DBPA replay.
     *
     * @return array{label: string, detail: string|null, replay: bool}
     */
    #[Computed]
    public function source(): array
    {
        $sample = $this->project?->metricSamples()->latest('captured_at')->first();
        $meta = $sample?->meta ?? [];

        if (($meta['source'] ?? null) === 'dbpa') {
            $detail = collect([$meta['scenario'] ?? null, $meta['config'] ?? null])
                ->filter()
                ->implode(' · ');

            return [
                'label' => 'Replay DBPA',
                'detail' => $detail === '' ? null : $detail,
                'replay' => true,
            ];
        }

        return [
            'label' => 'Live',
            'detail' => null,
            'replay' => false,
        ];
    }

    /**
     * The five strongest signals of the anomaly window.
     *
     * @return array<int, array{key: string, label: string, deviation: float, baseline: float, window: float}>
     */
    #[Computed]
    public function signals(): array
    {
        if ($this->project === null) {
            return [];
        }

        return app(MetricSeriesService::class)->anomalySignals($this->project, $this->minutes);
    }

    /**
     * @return Collection<int, PendingAction>
     */
    #[Computed]
    public function pendingActions(): Collection
    {
        return $this->project?->pendingActions()
            ->where('status', ActionStatus::Pending)
            ->latest('proposed_at')
            ->get() ?? collect();
    }

    /**
     * @return Collection<int, ActionLog>
     */
    #[Computed]
    public function recentLogs(): Collection
    {
        return $this->project?->actionLogs()->latest()->limit(8)->get() ?? collect();
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.health-dashboard-placeholder');
    }

    public function render(): View
    {
        return view('livewire.dashboard.health-dashboard', [
            'lastSampleAt' => $this->project?->metricSamples()->max('captured_at'),
            'projectCount' => Project::count(),
            'activeProjectCount' => Project::where('is_active', true)->count(),
        ]);
    }
}
