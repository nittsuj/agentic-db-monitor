<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\ActionLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** The latest SQL actions that were approved, denied or run. */
class RecentActionsTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Aksi SQL terakhir';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(ActionLog::query()->latest()->orderByDesc('id'))
            ->paginated([10])
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->since(),
                TextColumn::make('project_name')->label('Project')->searchable(),
                TextColumn::make('decision')->label('Keputusan')->badge(),
                TextColumn::make('command')->label('Perintah')->limit(80)->fontFamily('mono')->searchable(),
                TextColumn::make('actor')->label('Oleh'),
            ]);
    }
}
