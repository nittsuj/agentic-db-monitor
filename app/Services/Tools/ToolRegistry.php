<?php

declare(strict_types=1);

namespace App\Services\Tools;

use App\Actions\Tools\ReadLogAction;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Prism\Prism\Schema\NumberSchema;
use Prism\Prism\Schema\StringSchema;
use Prism\Prism\Tool;

/**
 * Local registry of the system tools the AI assistant may call.
 *
 * Each entry says what the tool does, which parameters it needs (type,
 * whether required, and the Laravel validation rules checked on the backend)
 * and which Action class runs it. execute() is the only way a tool runs: the
 * arguments from the model are validated first, and an invalid call never
 * reaches the action.
 */
class ToolRegistry
{
    /**
     * @var array<string, array{
     *     description: string,
     *     action: class-string,
     *     parameters: array<string, array{type: 'string'|'integer', description: string, required: bool, rules: list<string>}>
     * }>
     */
    protected array $tools = [
        'read_log' => [
            'description' => 'Log Reader: read the last lines of an application log file in storage/logs (for example laravel.log), optionally only the lines containing a keyword. Use it to find recent errors or warnings.',
            'action' => ReadLogAction::class,
            'parameters' => [
                'file' => [
                    'type' => 'string',
                    'description' => 'Log file name only, no folders, ending in .log (e.g. laravel.log)',
                    'required' => true,
                    // Letters, digits, dot, dash, underscore; must end in .log; no "/", "\" or "..".
                    'rules' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-][A-Za-z0-9._-]*\.log$/', 'not_regex:/\.\./'],
                ],
                'lines' => [
                    'type' => 'integer',
                    'description' => 'How many of the last lines to return, 1 to 200 (default 50)',
                    'required' => false,
                    'rules' => ['sometimes', 'integer', 'between:1,200'],
                ],
                'filter' => [
                    'type' => 'string',
                    'description' => 'Optional keyword; only lines containing it are returned (e.g. ERROR)',
                    'required' => false,
                    'rules' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9 ._:-]+$/'],
                ],
            ],
        ],
    ];

    /**
     * @return array<string, array{description: string, action: class-string, parameters: array<string, array{type: string, description: string, required: bool, rules: list<string>}>}>
     */
    public function all(): array
    {
        return $this->tools;
    }

    public function has(string $name): bool
    {
        return isset($this->tools[$name]);
    }

    /**
     * Validate the arguments against the tool's rules, then run its action.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function execute(string $name, array $arguments): array
    {
        $tool = $this->tools[$name] ?? throw new InvalidArgumentException("Unknown tool '{$name}'.");

        // Unknown keys are dropped: only declared parameters reach the action.
        $arguments = array_intersect_key($arguments, $tool['parameters']);
        $arguments = array_filter($arguments, fn (mixed $value): bool => $value !== null && $value !== '');

        $rules = array_map(fn (array $parameter): array => $parameter['rules'], $tool['parameters']);
        $validated = Validator::make($arguments, $rules)->validate();

        if (isset($validated['lines'])) {
            $validated['lines'] = (int) $validated['lines'];
        }

        return app($tool['action'])(...$validated);
    }

    /**
     * The registry's tools as Prism tools for the chat, each running through
     * execute() so the validation always applies.
     *
     * @return list<Tool>
     */
    public function prismTools(): array
    {
        $prismTools = [];

        foreach ($this->tools as $name => $tool) {
            $prismTool = (new Tool)->as($name)->for($tool['description']);

            foreach ($tool['parameters'] as $parameter => $spec) {
                $schema = $spec['type'] === 'integer'
                    ? new NumberSchema($parameter, $spec['description'])
                    : new StringSchema($parameter, $spec['description']);

                $prismTool->withParameter($schema, $spec['required']);
            }

            $prismTools[] = $prismTool->using(
                fn (mixed ...$arguments): string => json_encode(
                    $this->execute($name, $arguments),
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE,
                ),
            );
        }

        return $prismTools;
    }
}
