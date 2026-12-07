<?php

declare(strict_types=1);

namespace App\Livewire\Chat;

use App\Models\ToolExecutionLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * The tools log: every tool the assistant ran in the open chat (time, tool,
 * parameters, IP, status, output), newest first.
 *
 * Refreshes itself when ChatWindow sends `message-sent`, and follows the open
 * chat through the reactive activeSessionId.
 */
class ToolLogPanel extends Component
{
    public const LIMIT = 15;

    #[Reactive]
    public ?string $activeSessionId = null;

    /**
     * @return Collection<int, ToolExecutionLog>
     */
    #[Computed]
    public function logs(): Collection
    {
        if ($this->activeSessionId === null) {
            return new Collection;
        }

        // Only logs of the user's own chat, whatever id the browser sends.
        return ToolExecutionLog::query()
            ->whereHas('chatMessage.chatSession', fn ($query) => $query
                ->whereKey($this->activeSessionId)
                ->where('user_id', auth()->id()))
            ->latest('created_at')
            ->latest('id')
            ->limit(self::LIMIT)
            ->get();
    }

    #[On('message-sent')]
    public function refreshLogs(): void
    {
        unset($this->logs);
    }

    public function render(): View
    {
        return view('livewire.chat.tool-log-panel');
    }
}
