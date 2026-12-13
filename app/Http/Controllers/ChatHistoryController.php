<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ChatSession;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Read-only chat history of the signed-in user, with every tool the assistant
 * ran. Only the user's own sessions can be listed or opened.
 */
class ChatHistoryController extends Controller
{
    /**
     * The user's conversations, newest first, 15 a page. `q` searches the
     * title, the project name and the message text; `project` narrows to one
     * project. Both are optional and stay on the page links.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'project' => ['nullable', 'uuid'],
        ]);
        $q = trim($validated['q'] ?? '');
        $projectId = $validated['project'] ?? null;

        $sessions = ChatSession::query()
            // Ownership first. The OR conditions below sit inside one where()
            // group, so they can never widen this filter.
            ->whereBelongsTo($request->user())
            ->when($projectId, fn ($query) => $query->where('project_id', $projectId))
            ->when($q !== '', fn ($query) => $query->where(function ($inner) use ($q) {
                $inner->whereLike('title', "%{$q}%")
                    ->orWhereHas('project', fn ($p) => $p->whereLike('name', "%{$q}%"))
                    ->orWhereHas('messages', fn ($m) => $m->whereLike('content', "%{$q}%"));
            }))
            ->with('project')
            ->withCount('messages')
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Only projects the user has talked about, for the filter.
        $projects = Project::query()
            ->whereHas('chatSessions', fn ($s) => $s->whereBelongsTo($request->user()))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('chat.history.index', [
            'sessions' => $sessions,
            'projects' => $projects,
            'q' => $q,
            'projectId' => $projectId,
        ]);
    }

    /**
     * One conversation with its messages, their tool logs and each log's agent,
     * in a fixed number of queries however long it is (withFullHistory).
     */
    public function show(Request $request, string $session): View
    {
        $session = ChatSession::query()
            ->whereBelongsTo($request->user())
            ->with('project')
            ->withFullHistory()
            ->findOrFail($session);

        return view('chat.history.show', ['session' => $session]);
    }
}
