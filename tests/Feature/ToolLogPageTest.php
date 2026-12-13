<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ChatRole;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\MetricAnalyzer;
use App\Models\MutationPlanner;
use App\Models\QueryDiagnostician;
use App\Models\ToolExecutionLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ToolLogPageTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    /** @return list<Model> */
    protected function agents(): array
    {
        return [
            QueryDiagnostician::where('slug', QueryDiagnostician::SLUG)->sole(),
            MetricAnalyzer::where('slug', MetricAnalyzer::SLUG)->sole(),
            MutationPlanner::where('slug', MutationPlanner::SLUG)->sole(),
        ];
    }

    /** An assistant reply in a session of $owner (the user by default). */
    protected function reply(?User $owner = null): ChatMessage
    {
        $session = ChatSession::factory()->for($owner ?? $this->user)->create();

        return ChatMessage::factory()->for($session)->create(['role' => ChatRole::Assistant]);
    }

    /** A tool call made with $owner's API token: no chat message. */
    protected function apiLog(?User $owner = null): ToolExecutionLog
    {
        return ToolExecutionLog::factory()->create([
            'chat_message_id' => null,
            'user_id' => ($owner ?? $this->user)->id,
        ]);
    }

    /**
     * @param  array<string, string>  $query
     * @return list<string>
     */
    protected function listedIds(array $query = []): array
    {
        $ids = [];

        $this->actingAs($this->user)
            ->get(route('tools.logs', $query))
            ->assertOk()
            ->assertViewHas('logs', function ($logs) use (&$ids): bool {
                $ids = $logs->pluck('id')->all();

                return true;
            });

        return $ids;
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('tools.logs'))->assertRedirect(route('login'));
    }

    public function test_it_shows_my_chat_logs(): void
    {
        $reply = $this->reply();
        $log = ToolExecutionLog::factory()->for($reply)->create(['tool_name' => 'list_tables']);

        $this->assertSame([$log->id], $this->listedIds());

        $this->actingAs($this->user)
            ->get(route('tools.logs'))
            ->assertSee('list_tables')
            ->assertSee(route('chat.history.show', $reply->chat_session_id));
    }

    public function test_it_shows_my_api_logs_marked_as_api(): void
    {
        $log = $this->apiLog();

        $this->assertSame([$log->id], $this->listedIds());

        $this->actingAs($this->user)->get(route('tools.logs'))->assertSee('API');
    }

    public function test_it_never_shows_other_users_logs(): void
    {
        $stranger = User::factory()->create();
        ToolExecutionLog::factory()->for($this->reply($stranger))->create(['tool_name' => 'get_slow_queries']);
        $this->apiLog($stranger)->update(['tool_name' => 'get_slow_queries']);
        $mine = ToolExecutionLog::factory()->for($this->reply())->create(['tool_name' => 'list_tables']);

        $this->assertSame([$mine->id], $this->listedIds());
        $this->assertSame([], $this->listedIds(['q' => 'get_slow_queries']));
    }

    public function test_search_matches_the_tool_name_and_arguments(): void
    {
        $reply = $this->reply();
        $slow = ToolExecutionLog::factory()->for($reply)->create(['tool_name' => 'get_slow_queries']);
        ToolExecutionLog::factory()->for($reply)->create(['tool_name' => 'list_tables']);
        $byArgument = ToolExecutionLog::factory()->for($reply)->create(['tool_name' => 'describe_table', 'arguments' => ['table' => 'payments']]);

        $this->assertSame([$slow->id], $this->listedIds(['q' => 'get_slow']));
        $this->assertSame([$byArgument->id], $this->listedIds(['q' => 'payments']));
    }

    public function test_status_filter(): void
    {
        $reply = $this->reply();
        ToolExecutionLog::factory()->for($reply)->success()->create();
        $error = ToolExecutionLog::factory()->for($reply)->error()->create();

        $this->assertSame([$error->id], $this->listedIds(['status' => 'error']));
    }

    public function test_agent_filter(): void
    {
        [$diagnostician, $analyzer] = $this->agents();
        $reply = $this->reply();
        ToolExecutionLog::factory()->for($reply)->forAgent($diagnostician)->create();
        $metric = ToolExecutionLog::factory()->for($reply)->forAgent($analyzer)->create();

        $this->assertSame([$metric->id], $this->listedIds(['agent' => 'metric_analyzer']));
    }

    public function test_bad_filter_values_are_rejected_without_a_crash(): void
    {
        $this->actingAs($this->user)
            ->from(route('tools.logs'))
            ->get(route('tools.logs', ['status' => 'maybe']))
            ->assertStatus(302)
            ->assertSessionHasErrors('status');

        $this->actingAs($this->user)
            ->from(route('tools.logs'))
            ->get(route('tools.logs', ['agent' => 'hacker']))
            ->assertStatus(302)
            ->assertSessionHasErrors('agent');
    }

    public function test_pages_of_twenty_keep_the_filter(): void
    {
        ToolExecutionLog::factory()->count(25)->for($this->reply())->error()->create();

        $this->assertCount(20, $this->listedIds(['status' => 'error']));
        $this->assertCount(5, $this->listedIds(['status' => 'error', 'page' => '2']));

        $this->actingAs($this->user)
            ->get(route('tools.logs', ['status' => 'error']))
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('status=error', false);
    }

    public function test_tool_output_is_escaped(): void
    {
        ToolExecutionLog::factory()->for($this->reply())->create(['result' => '<script>alert(1)</script>']);

        $this->actingAs($this->user)
            ->get(route('tools.logs'))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_an_empty_page_and_an_empty_filter_say_so(): void
    {
        $this->actingAs($this->user)->get(route('tools.logs'))->assertSee('Belum ada log alat.');
        $this->actingAs($this->user)->get(route('tools.logs', ['q' => 'zzzz']))->assertSee('Tidak ada log yang cocok.');
    }

    public function test_the_number_of_queries_does_not_grow_with_the_number_of_logs(): void
    {
        $agents = $this->agents();
        $this->actingAs($this->user);
        $this->user->can('manage-projects');

        $make = function (int $count) use ($agents): void {
            for ($i = 0; $i < $count; $i++) {
                ToolExecutionLog::factory()->for($this->reply())->forAgent($agents[$i % 3])->create();
            }
            $this->apiLog();
        };

        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('tools.logs'))->assertOk();
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };

        $make(5);
        $small = $count();
        $make(60);

        $this->assertSame($small, $count());
    }

    public function test_the_history_page_links_here(): void
    {
        $this->actingAs($this->user)
            ->get(route('chat.history'))
            ->assertSee('href="'.route('tools.logs').'"', false);
    }
}
