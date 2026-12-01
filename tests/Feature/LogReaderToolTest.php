<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Tools\ReadLogAction;
use App\Services\Tools\ToolRegistry;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Prism\Prism\ValueObjects\ToolError;
use Tests\TestCase;

class LogReaderToolTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();

        $this->file = storage_path('logs/adbm-test-reader.log');
        $lines = [];
        for ($i = 1; $i <= 120; $i++) {
            $lines[] = $i % 10 === 0 ? "[2026-12-01] local.ERROR: failure {$i}" : "[2026-12-01] local.INFO: ok {$i}";
        }
        file_put_contents($this->file, implode("\n", $lines)."\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->file);

        parent::tearDown();
    }

    public function test_the_registry_declares_read_log_with_its_description_and_required_parameters(): void
    {
        $tool = app(ToolRegistry::class)->all()['read_log'];

        $this->assertNotEmpty($tool['description']);
        $this->assertSame(ReadLogAction::class, $tool['action']);
        $this->assertTrue($tool['parameters']['file']['required']);
        $this->assertFalse($tool['parameters']['lines']['required']);
    }

    public function test_it_returns_the_last_lines(): void
    {
        $result = app(ToolRegistry::class)->execute('read_log', ['file' => 'adbm-test-reader.log', 'lines' => 5]);

        $this->assertSame(5, $result['lines_returned']);
        $this->assertStringEndsWith('failure 120', end($result['lines']));
    }

    public function test_the_filter_keeps_only_matching_lines(): void
    {
        $result = app(ToolRegistry::class)->execute('read_log', ['file' => 'adbm-test-reader.log', 'lines' => 3, 'filter' => 'ERROR']);

        $this->assertSame(3, $result['lines_returned']);
        foreach ($result['lines'] as $line) {
            $this->assertStringContainsString('ERROR', $line);
        }
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function invalidArguments(): array
    {
        return [
            'path traversal' => [['file' => '../../.env']],
            'absolute path' => [['file' => '/etc/passwd']],
            'not a .log file' => [['file' => 'secrets.txt']],
            'shell injection in file' => [['file' => 'laravel.log; rm -rf /']],
            'dots then .log' => [['file' => '..log']],
            'missing file' => [[]],
            'lines too large' => [['file' => 'laravel.log', 'lines' => 5000]],
            'lines not an integer' => [['file' => 'laravel.log', 'lines' => 'ten']],
            'shell characters in filter' => [['file' => 'laravel.log', 'filter' => '$(whoami)']],
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    #[DataProvider('invalidArguments')]
    public function test_invalid_arguments_are_rejected_by_the_validator(array $arguments): void
    {
        $this->expectException(ValidationException::class);

        app(ToolRegistry::class)->execute('read_log', $arguments);
    }

    public function test_a_valid_name_that_does_not_exist_is_refused_by_the_action(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(ToolRegistry::class)->execute('read_log', ['file' => 'does-not-exist.log']);
    }

    public function test_the_action_refuses_paths_outside_the_log_directory_on_its_own(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ReadLogAction)('../../composer.json');
    }

    public function test_the_prism_tool_turns_a_rejected_call_into_a_tool_error(): void
    {
        $tool = collect(app(ToolRegistry::class)->prismTools())->sole();

        $this->assertSame('read_log', $tool->name());
        $this->assertInstanceOf(ToolError::class, $tool->handle(file: '../../.env'));

        $output = json_decode($tool->handle(file: 'adbm-test-reader.log', lines: 2), true);
        $this->assertSame(2, $output['lines_returned']);
    }

    public function test_no_shell_function_is_used_by_the_tool(): void
    {
        foreach ([app_path('Actions/Tools/ReadLogAction.php'), app_path('Services/Tools/ToolRegistry.php')] as $path) {
            $code = file_get_contents($path);
            $this->assertDoesNotMatchRegularExpression('/\b(shell_exec|passthru|system|exec|proc_open|popen)\s*\(/', $code, $path);
        }
    }
}
