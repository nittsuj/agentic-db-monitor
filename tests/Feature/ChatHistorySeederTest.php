<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ChatRole;
use App\Livewire\Chat\ChatWindow;
use App\Livewire\Shell\Sidebar;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\MetricAnalyzer;
use App\Models\MutationPlanner;
use App\Models\Project;
use App\Models\QueryDiagnostician;
use App\Models\ToolExecutionLog;
use App\Models\User;
use Database\Seeders\ChatHistorySeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChatHistorySeederTest extends TestCase
{
    use RefreshDatabase;

    protected function historySessions()
    {
        return ChatSession::where('title', ChatHistorySeeder::TITLE);
    }

    public function test_seeding_builds_a_related_history_for_each_demo_project(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@example.com')->sole();
        $sessions = $this->historySessions()->with(['user', 'project', 'messages.toolExecutionLogs.loggable'])->get();

        $this->assertSame(['Local MySQL Playground', 'Local Postgres Playground'], $sessions->pluck('project.name')->sort()->values()->all());

        foreach ($sessions as $session) {
            $this->assertTrue($session->user->is($admin));
            $this->assertCount(ChatHistorySeeder::TURNS * 2, $session->messages);

            $replies = $session->messages->where('role', ChatRole::Assistant);
            $questions = $session->messages->where('role', ChatRole::User);
            $this->assertCount(ChatHistorySeeder::TURNS, $replies);

            foreach ($replies as $reply) {
                $this->assertCount(ChatHistorySeeder::LOGS_PER_REPLY, $reply->toolExecutionLogs);
            }

            foreach ($questions as $question) {
                $this->assertCount(0, $question->toolExecutionLogs, 'A user message never has tool logs.');
            }

            $agentTypes = $session->messages->flatMap->toolExecutionLogs->map(fn (ToolExecutionLog $log) => $log->loggable::class)->unique()->sort()->values()->all();
            $this->assertSame([MetricAnalyzer::class, MutationPlanner::class, QueryDiagnostician::class], $agentTypes);
        }
    }

    public function test_every_log_points_to_an_existing_message_and_agent_and_its_tool_belongs_to_that_agent(): void
    {
        $this->seed(DatabaseSeeder::class);

        $logs = ToolExecutionLog::with(['chatMessage.chatSession', 'loggable'])->get();

        $originalLogs = $logs->filter(fn (ToolExecutionLog $log): bool => $log->chatMessage->chatSession->title === ChatHistorySeeder::TITLE);
        $this->assertSame(2 * ChatHistorySeeder::TURNS * ChatHistorySeeder::LOGS_PER_REPLY, $originalLogs->count());

        foreach ($logs as $log) {
            $this->assertNotNull($log->chatMessage);
            $this->assertNotNull($log->loggable);
            $this->assertTrue($log->loggable->handlesTool($log->tool_name), "{$log->tool_name} is not handled by ".$log->loggable::class);
        }

        $this->assertTrue($logs->contains(fn (ToolExecutionLog $log) => $log->status->value === 'error'), 'The seed includes failed calls too.');
    }

    public function test_seeding_again_adds_nothing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = [ChatSession::count(), ChatMessage::count(), ToolExecutionLog::count()];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, [ChatSession::count(), ChatMessage::count(), ToolExecutionLog::count()]);
    }

    public function test_the_chat_page_still_opens_the_demo_conversation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('email', 'admin@example.com')->sole());
        session(['active_project_id' => Project::where('name', 'Local MySQL Playground')->value('id')]);

        $sessionId = Livewire::test(ChatWindow::class)->get('chatSessionId');

        $this->assertSame('Playground chat', ChatSession::find($sessionId)->title);
    }

    public function test_the_seeded_history_can_be_opened_on_the_history_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('email', 'admin@example.com')->sole());

        $session = $this->historySessions()->firstOrFail();

        $this->get(route('chat.history'))->assertOk()->assertSee(route('chat.history.show', $session));
        $this->get(route('chat.history.show', $session))->assertOk()->assertSee('Query Diagnostician');
    }

    public function test_resetting_the_demo_data_does_not_add_history(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->seed(DatabaseSeeder::class);
        $before = ToolExecutionLog::count();

        Livewire::test(Sidebar::class)->call('resetDemoData');

        $this->assertSame($before, ToolExecutionLog::count());
    }

    public function test_without_the_demo_user_it_does_nothing(): void
    {
        $this->seed(ChatHistorySeeder::class);

        $this->assertSame(0, ChatSession::count());
    }

    public function test_each_demo_project_gets_the_titled_conversations_too(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@example.com')->sole();

        foreach (Project::whereIn('name', ['Local MySQL Playground', 'Local Postgres Playground'])->get() as $project) {
            $past = ChatSession::whereBelongsTo($admin)->whereBelongsTo($project)->where('title', '!=', 'Playground chat')
                ->with('messages.toolExecutionLogs')->get();

            $this->assertCount(1 + count(ChatHistorySeeder::TITLES), $past);
            $this->assertEqualsCanonicalizing([ChatHistorySeeder::TITLE, ...ChatHistorySeeder::TITLES], $past->pluck('title')->all());

            foreach ($past->whereIn('title', ChatHistorySeeder::TITLES) as $session) {
                $this->assertCount(ChatHistorySeeder::SHORT_TURNS * 2, $session->messages);
                $this->assertTrue($session->created_at->lte(now()->subDays(4)), 'Older than the demo conversations.');
                $this->assertTrue($session->created_at->gte(now()->subDays(31)));

                foreach ($session->messages->where('role', ChatRole::Assistant) as $reply) {
                    $this->assertContains($reply->toolExecutionLogs->count(), [1, 2]);
                }
            }
        }
    }

    public function test_the_extra_history_is_the_same_on_every_run(): void
    {
        $snapshot = fn (): array => ToolExecutionLog::with('chatMessage.chatSession')->get()
            ->map(fn (ToolExecutionLog $log): string => $log->chatMessage->chatSession->title.'|'.$log->tool_name.'|'.$log->status->value)
            ->sort()->values()->all();

        $this->seed(DatabaseSeeder::class);
        $first = $snapshot();

        ToolExecutionLog::query()->delete();
        ChatMessage::query()->delete();
        ChatSession::where('title', '!=', 'Playground chat')->delete();
        $this->seed(ChatHistorySeeder::class);

        $this->assertSame($first, $snapshot());
    }

    public function test_the_history_page_can_search_and_page_through_the_seed(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('email', 'admin@example.com')->sole());

        $this->get(route('chat.history', ['q' => 'deadlock']))
            ->assertOk()
            ->assertViewHas('sessions', fn ($sessions): bool => $sessions->count() === 2
                && $sessions->every(fn (ChatSession $session): bool => $session->title === 'Deadlock di tabel payments'));

        $this->get(route('chat.history'))
            ->assertOk()
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('rel="next"', false);
    }
}
