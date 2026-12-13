<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ActionStatus;
use App\Filament\Widgets\AppStatsOverview;
use App\Filament\Widgets\RecentActionsTable;
use App\Filament\Widgets\TopToolsChart;
use App\Models\ActionLog;
use App\Models\ChatSession;
use App\Models\PendingAction;
use App\Models\Project;
use App\Models\ToolExecutionLog;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->admin()->create();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /**
     * The widget's stats keyed by label: [value, description].
     *
     * @return array<string, array{0: string, 1: string}>
     */
    protected function stats(): array
    {
        $method = new ReflectionMethod(AppStatsOverview::class, 'getStats');

        return collect($method->invoke(new AppStatsOverview))
            ->mapWithKeys(fn (Stat $stat): array => [
                (string) $stat->getLabel() => [(string) $stat->getValue(), (string) $stat->getDescription()],
            ])
            ->all();
    }

    public function test_guests_are_sent_to_the_apps_login(): void
    {
        $this->get('/panel')->assertRedirect(route('login'));
    }

    public function test_staf_get_a_403(): void
    {
        $this->actingAs(User::factory()->staf()->create())
            ->get('/panel')
            ->assertForbidden();
    }

    public function test_a_user_without_a_role_gets_a_403(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/panel')
            ->assertForbidden();
    }

    public function test_a_signed_in_user_sees_the_overview(): void
    {
        $this->actingAs($this->user)
            ->get('/panel')
            ->assertOk()
            ->assertSee('Ringkasan')
            ->assertSee('Kembali ke aplikasi')
            ->assertSee('href="/dashboard"', false);
    }

    public function test_the_overview_works_on_an_empty_app(): void
    {
        $this->actingAs($this->user)->get('/panel')->assertOk();

        Livewire::actingAs($this->user)->test(AppStatsOverview::class)->assertOk();
        Livewire::actingAs($this->user)->test(TopToolsChart::class)->assertOk();
        Livewire::actingAs($this->user)->test(RecentActionsTable::class)->assertOk();
    }

    public function test_the_stats_count_the_whole_app(): void
    {
        Project::factory()->count(2)->create();
        ChatSession::factory()->count(4)->create();
        ToolExecutionLog::factory()->count(3)->success()->create();
        ToolExecutionLog::factory()->count(2)->error()->create();
        ToolExecutionLog::factory()->error()->create(['created_at' => now()->subDays(10)]);
        PendingAction::factory()->count(2)->create(['status' => ActionStatus::Pending]);
        PendingAction::factory()->create(['status' => ActionStatus::Executed]);

        $stats = $this->stats();

        $this->assertSame((string) User::count(), $stats['Pengguna'][0]);
        $this->assertSame((string) Project::count(), $stats['Project'][0]);
        // Each tool log's factory makes its own conversation too.
        $this->assertSame((string) ChatSession::count(), $stats['Percakapan'][0]);
        $this->assertGreaterThanOrEqual(4, ChatSession::count());
        // The 10-day-old error is left out of the week.
        $this->assertSame('5', $stats['Panggilan alat (7 hari)'][0]);
        $this->assertSame('2 gagal', $stats['Panggilan alat (7 hari)'][1]);
        $this->assertSame('2', $stats['Menunggu persetujuan'][0]);
        $this->assertSame('0', $stats['Pemindaian'][0]);

        Livewire::actingAs($this->user)
            ->test(AppStatsOverview::class)
            ->assertSee('Panggilan alat (7 hari)')
            ->assertSee('2 gagal');
    }

    public function test_the_chart_ranks_the_most_used_tools(): void
    {
        ToolExecutionLog::factory()->count(3)->create(['tool_name' => 'list_tables']);
        ToolExecutionLog::factory()->create(['tool_name' => 'get_slow_queries']);

        $data = (new ReflectionMethod(TopToolsChart::class, 'getData'))->invoke(new TopToolsChart);

        $this->assertSame(['list_tables', 'get_slow_queries'], $data['labels']);
        $this->assertSame([3, 1], $data['datasets'][0]['data']);
    }

    public function test_the_table_shows_the_ten_newest_actions(): void
    {
        $logs = collect(range(1, 12))->map(
            fn (int $i): ActionLog => ActionLog::factory()->create(['created_at' => now()->subMinutes(20 - $i)]),
        );

        Livewire::actingAs($this->user)
            ->test(RecentActionsTable::class)
            ->assertCanSeeTableRecords($logs->slice(2))
            ->assertCanNotSeeTableRecords($logs->take(2));
    }
}
