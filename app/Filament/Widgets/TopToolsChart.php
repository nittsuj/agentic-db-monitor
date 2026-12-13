<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\ToolExecutionLog;
use Filament\Widgets\ChartWidget;

/** The five tools the agents called most, across all users. */
class TopToolsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Alat paling sering dipakai';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = ToolExecutionLog::query()
            ->select('tool_name')
            ->selectRaw('count(*) as total')
            ->groupBy('tool_name')
            ->orderByDesc('total')
            ->orderBy('tool_name')
            ->limit(5)
            ->get();

        return [
            'datasets' => [
                ['label' => 'Dipanggil', 'data' => $rows->pluck('total')->map(fn ($n): int => (int) $n)->all()],
            ],
            'labels' => $rows->pluck('tool_name')->all(),
        ];
    }
}
