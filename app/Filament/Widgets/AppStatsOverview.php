<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\ActionStatus;
use App\Enums\ScanStatus;
use App\Enums\ToolExecutionStatus;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\PendingAction;
use App\Models\Project;
use App\Models\ScanRun;
use App\Models\ToolExecutionLog;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Whole-app counts, one count() query each. */
class AppStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $weekAgo = now()->subDays(7);
        $toolCallsWeek = ToolExecutionLog::where('created_at', '>=', $weekAgo)->count();
        $toolErrorsWeek = ToolExecutionLog::where('created_at', '>=', $weekAgo)
            ->where('status', ToolExecutionStatus::Error)
            ->count();

        return [
            Stat::make('Pengguna', User::count())
                ->description('akun terdaftar')
                ->icon('heroicon-o-users'),
            Stat::make('Project', Project::count())
                ->description('database dipantau')
                ->icon('heroicon-o-circle-stack'),
            Stat::make('Percakapan', ChatSession::count())
                ->description(ChatMessage::count().' pesan')
                ->icon('heroicon-o-chat-bubble-left-right'),
            Stat::make('Panggilan alat (7 hari)', $toolCallsWeek)
                ->description($toolErrorsWeek.' gagal')
                ->color($toolErrorsWeek > 0 ? 'danger' : 'success')
                ->icon('heroicon-o-wrench-screwdriver'),
            Stat::make('Menunggu persetujuan', PendingAction::where('status', ActionStatus::Pending)->count())
                ->description('usulan SQL')
                ->color('warning')
                ->icon('heroicon-o-clock'),
            Stat::make('Pemindaian', ScanRun::count())
                ->description(ScanRun::where('status', ScanStatus::Failed)->count().' gagal')
                ->icon('heroicon-o-magnifying-glass'),
        ];
    }
}
