<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ToolExecutionStatus;
use App\Models\ToolExecutionLog;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Every tool the agents ran for the signed-in user, newest first, 20 a page:
 * calls made by the chat assistant in the user's own conversations, and calls
 * made with the user's API token. Filters stay on the page links.
 */
class ToolLogController extends Controller
{
    public function index(Request $request): View
    {
        // query_diagnostician, metric_analyzer, mutation_planner
        $agents = array_keys(Relation::morphMap());

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ToolExecutionStatus::class)],
            'agent' => ['nullable', Rule::in($agents)],
        ]);
        $q = trim($validated['q'] ?? '');
        $status = $validated['status'] ?? null;
        $agent = $validated['agent'] ?? null;
        $user = $request->user();

        $logs = ToolExecutionLog::query()
            // Ownership: chat logs of my sessions, OR API logs with my user_id.
            // Grouped, so the OR cannot widen the filters below.
            ->where(function ($own) use ($user) {
                $own->whereHas('chatMessage.chatSession', fn ($s) => $s->whereBelongsTo($user))
                    ->orWhere('user_id', $user->id);
            })
            ->when($q !== '', fn ($query) => $query->where(function ($inner) use ($q) {
                $inner->whereLike('tool_name', "%{$q}%")
                    ->orWhereLike('arguments', "%{$q}%");
            }))
            ->when($status, fn ($query, $status) => $query->where('status', $status))
            ->when($agent, fn ($query, $agent) => $query->where('loggable_type', $agent))
            ->with(['loggable', 'chatMessage'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('tools.logs.index', [
            'logs' => $logs,
            'agents' => $agents,
            'filters' => ['q' => $q, 'status' => $status, 'agent' => $agent],
        ]);
    }
}
