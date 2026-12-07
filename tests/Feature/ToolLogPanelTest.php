<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Chat\ToolLogPanel;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\ToolExecutionLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ToolLogPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_the_open_chats_tool_logs_and_refreshes_on_message_sent(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $session = ChatSession::factory()->create(['user_id' => $user->id]);
        $message = ChatMessage::factory()->create(['chat_session_id' => $session->id]);

        $component = Livewire::test(ToolLogPanel::class, ['activeSessionId' => $session->id])
            ->assertSee('Belum ada tool');

        ToolExecutionLog::factory()->create([
            'chat_message_id' => $message->id,
            'tool_name' => 'read_log',
            'arguments' => ['file' => 'laravel.log'],
            'ip_address' => '10.1.2.3',
        ]);

        $component->dispatch('message-sent', sessionId: $session->id)
            ->assertSee('read_log')
            ->assertSee('10.1.2.3')
            ->assertSee('laravel.log');
    }

    public function test_it_never_shows_another_users_logs(): void
    {
        $other = ChatSession::factory()->create(['user_id' => User::factory()->create()->id]);
        ToolExecutionLog::factory()->create([
            'chat_message_id' => ChatMessage::factory()->create(['chat_session_id' => $other->id])->id,
            'tool_name' => 'read_log',
        ]);

        $this->actingAs(User::factory()->create());

        Livewire::test(ToolLogPanel::class, ['activeSessionId' => $other->id])
            ->assertDontSee('read_log');
    }
}
