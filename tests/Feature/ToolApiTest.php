<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ToolExecutionStatus;
use App\Models\QueryDiagnostician;
use App\Models\ToolExecutionLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ToolApiTest extends TestCase
{
    use RefreshDatabase;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();

        $this->file = storage_path('logs/adbm-api-reader.log');
        file_put_contents($this->file, "[2026-12-01] local.INFO: started\n[2026-12-01] local.ERROR: boom\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->file);

        parent::tearDown();
    }

    public function test_guests_are_refused(): void
    {
        $this->postJson('/api/tools/read_log', ['file' => 'adbm-api-reader.log'])->assertUnauthorized();
    }

    public function test_a_token_without_the_tools_ability_is_forbidden(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['chat:ai']);

        $this->postJson('/api/tools/read_log', ['file' => 'adbm-api-reader.log'])->assertForbidden();
        $this->getJson('/api/tools')->assertForbidden();
        $this->assertSame(0, ToolExecutionLog::count());
    }

    public function test_it_lists_the_registry(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['tools:run']);

        $this->getJson('/api/tools')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'read_log')
            ->assertJsonPath('data.0.parameters.file.required', true)
            ->assertJsonMissingPath('data.0.action');
    }

    public function test_it_runs_the_tool_and_logs_time_tool_parameters_ip_and_status(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['tools:run']);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.9.8.7'])
            ->postJson('/api/tools/read_log', ['file' => 'adbm-api-reader.log', 'filter' => 'ERROR'])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.lines_returned', 1)
            ->assertJsonPath('data.lines.0', '[2026-12-01] local.ERROR: boom');

        $log = ToolExecutionLog::findOrFail($response->json('log_id'));
        $this->assertSame('read_log', $log->tool_name);
        $this->assertSame(['file' => 'adbm-api-reader.log', 'filter' => 'ERROR'], $log->arguments);
        $this->assertSame('10.9.8.7', $log->ip_address);
        $this->assertSame(ToolExecutionStatus::Success, $log->status);
        $this->assertSame($user->id, $log->user_id);
        $this->assertNull($log->chat_message_id);
        $this->assertInstanceOf(QueryDiagnostician::class, $log->loggable);
        $this->assertNotNull($log->created_at);
    }

    public function test_invalid_parameters_get_a_422_and_are_logged_as_errors(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['tools:run']);

        $this->postJson('/api/tools/read_log', ['file' => '../../.env'])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'error')
            ->assertJsonValidationErrors('file');

        $log = ToolExecutionLog::sole();
        $this->assertSame(ToolExecutionStatus::Error, $log->status);
        $this->assertSame(['file' => '../../.env'], $log->arguments);
    }

    public function test_a_missing_log_file_gets_a_422(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['tools:run']);

        $this->postJson('/api/tools/read_log', ['file' => 'nope.log'])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'error');

        $this->assertSame(ToolExecutionStatus::Error, ToolExecutionLog::sole()->status);
    }

    public function test_an_unknown_tool_is_a_404(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['tools:run']);

        $this->postJson('/api/tools/port_scan', ['host' => '127.0.0.1'])->assertNotFound();
    }
}
