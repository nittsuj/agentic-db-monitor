<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\ToolExecutionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RunToolRequest;
use App\Models\ToolExecutionLog;
use App\Services\Ai\AgentRegistry;
use App\Services\Tools\ToolRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Routes HTTP calls to the tools of the ToolRegistry.
 *
 * GET  /api/tools          lists the tools and their parameters.
 * POST /api/tools/{tool}   validates the JSON body against the tool's rules,
 *                          runs it, and logs the call (time, tool, parameters,
 *                          IP, status) in tool_execution_logs.
 */
class ToolController extends Controller
{
    public function index(Request $request, ToolRegistry $registry): JsonResponse
    {
        abort_unless((bool) $request->user()?->tokenCan('tools:run'), 403);

        $tools = collect($registry->all())->map(fn (array $tool, string $name): array => [
            'name' => $name,
            'description' => $tool['description'],
            'parameters' => collect($tool['parameters'])->map(fn (array $parameter): array => [
                'type' => $parameter['type'],
                'description' => $parameter['description'],
                'required' => $parameter['required'],
            ]),
        ])->values();

        return response()->json(['status' => 'success', 'data' => $tools]);
    }

    public function run(RunToolRequest $request, string $tool, ToolRegistry $registry, AgentRegistry $agents): JsonResponse
    {
        abort_unless($registry->has($tool), 404, "Unknown tool '{$tool}'.");

        $arguments = $request->json()->all();
        $started = hrtime(true);

        try {
            $result = $registry->execute($tool, $arguments);
        } catch (ValidationException $exception) {
            $this->log($request, $tool, $arguments, $agents, $started, error: $exception->getMessage());

            throw $exception;
        } catch (InvalidArgumentException $exception) {
            $log = $this->log($request, $tool, $arguments, $agents, $started, error: $exception->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
                'log_id' => $log->id,
            ], 422);
        }

        $log = $this->log($request, $tool, $arguments, $agents, $started, result: $result);

        return response()->json([
            'status' => 'success',
            'tool' => $tool,
            'data' => $result,
            'log_id' => $log->id,
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $arguments
     * @param  array<string, mixed>|null  $result
     */
    private function log(
        Request $request,
        string $tool,
        array $arguments,
        AgentRegistry $agents,
        int $started,
        ?array $result = null,
        ?string $error = null,
    ): ToolExecutionLog {
        $agent = $agents->forTool($tool);

        return ToolExecutionLog::create([
            'user_id' => $request->user()->getAuthIdentifier(),
            'loggable_type' => $agent->getMorphClass(),
            'loggable_id' => $agent->getKey(),
            'tool_name' => $tool,
            'arguments' => $arguments,
            'result' => $result === null ? null : json_encode($result, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'status' => $error === null ? ToolExecutionStatus::Success : ToolExecutionStatus::Error,
            'error' => $error,
            'duration_ms' => (int) round((hrtime(true) - $started) / 1_000_000),
            'ip_address' => $request->ip(),
        ]);
    }
}
