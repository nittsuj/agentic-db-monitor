<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AiSetting;
use App\Services\Ai\AiProviderConfig;
use App\Services\Ai\ProviderFallback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use PHPUnit\Framework\Attributes\DataProvider;
use Prism\Prism\Exceptions\PrismException;
use Prism\Prism\Exceptions\PrismProviderOverloadedException;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class ProviderFallbackTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: Throwable, 1: bool}>
     */
    public static function failures(): array
    {
        return [
            'connection refused' => [new ConnectionException('cURL error 7: Failed to connect to localhost port 11434'), true],
            'timeout' => [new ConnectionException('cURL error 28: Operation timed out'), true],
            'provider 500' => [PrismException::providerResponseError('Down', 500), true],
            'provider 502' => [PrismException::providerResponseError('Bad gateway', 502), true],
            'overloaded' => [new PrismProviderOverloadedException('ollama'), true],
            'wrapped connection error' => [new RuntimeException('Request failed', 0, new ConnectionException('refused')), true],
            'wrong key' => [PrismException::providerResponseError('Unauthorized', 401), false],
            'unknown model' => [PrismException::providerResponseError('model not found', 404), false],
            'rate limited' => [PrismException::providerResponseError('Too many', 429), false],
            'bug in our code' => [new RuntimeException('Undefined index'), false],
        ];
    }

    #[DataProvider('failures')]
    public function test_knows_when_the_provider_is_unreachable(Throwable $exception, bool $expected): void
    {
        $this->assertSame($expected, ProviderFallback::isUnreachable($exception));
    }

    public function test_falls_back_to_the_saved_senopati_settings(): void
    {
        $failed = $this->activeOllama();
        $this->saveSenopati('its-key');

        $backup = app(ProviderFallback::class)->for($failed, $this->outage());

        $this->assertNotNull($backup);
        $this->assertSame(AiProviderConfig::OPENAI_COMPATIBLE, $backup['provider']);
        $this->assertSame('qwen3:14b', $backup['model']);
        $this->assertSame('its-key', $backup['api_key']);
        $this->assertSame('deepseek', $backup['prism']);
    }

    public function test_does_not_fall_back_on_a_setup_error(): void
    {
        $failed = $this->activeOllama();
        $this->saveSenopati('its-key');

        $this->assertNull(app(ProviderFallback::class)->for($failed, PrismException::providerResponseError('Unauthorized', 401)));
    }

    public function test_does_not_fall_back_without_a_senopati_key(): void
    {
        $failed = $this->activeOllama();

        $this->assertNull(app(ProviderFallback::class)->for($failed, $this->outage()));

        $this->saveSenopati('');

        $this->assertNull(app(ProviderFallback::class)->for($failed, $this->outage()));
    }

    public function test_never_falls_back_to_the_provider_that_failed(): void
    {
        $failed = AiProviderConfig::resolve(AiSetting::create([
            'provider' => AiProviderConfig::OPENAI_COMPATIBLE,
            'model' => 'qwen3:14b',
            'base_url' => 'https://senopati.its.ac.id/llm-gateway/v1',
            'api_key' => 'its-key',
            'is_active' => true,
        ]));

        $this->assertNull(app(ProviderFallback::class)->for($failed, $this->outage()));
    }

    public function test_an_empty_backup_provider_turns_the_fallback_off(): void
    {
        config(['llm-hub.fallback_provider' => '']);
        $failed = $this->activeOllama();
        $this->saveSenopati('its-key');

        $this->assertNull(app(ProviderFallback::class)->for($failed, $this->outage()));
    }

    public function test_a_keyless_backup_uses_its_defaults_when_nothing_is_saved(): void
    {
        config(['llm-hub.fallback_provider' => 'ollama']);
        $failed = AiProviderConfig::resolve(AiSetting::create([
            'provider' => 'groq',
            'model' => 'openai/gpt-oss-120b',
            'api_key' => 'groq-key',
            'is_active' => true,
        ]));

        $backup = app(ProviderFallback::class)->for($failed, $this->outage());

        $this->assertNotNull($backup);
        $this->assertSame('ollama', $backup['provider']);
        $this->assertSame(AiProviderConfig::defaults('ollama')['model'], $backup['model']);
    }

    /**
     * @return array{provider: string, model: string, base_url: string, prism: string, api_key: string}
     */
    private function activeOllama(): array
    {
        return AiProviderConfig::resolve(AiSetting::create([
            'provider' => 'ollama',
            'model' => 'llama3.1',
            'base_url' => 'http://localhost:11434',
            'is_active' => true,
        ]));
    }

    private function saveSenopati(string $key): void
    {
        AiSetting::create([
            'provider' => AiProviderConfig::OPENAI_COMPATIBLE,
            'model' => 'qwen3:14b',
            'base_url' => 'https://senopati.its.ac.id/llm-gateway/v1',
            'api_key' => $key,
            'is_active' => false,
        ]);
    }

    private function outage(): ConnectionException
    {
        return new ConnectionException('cURL error 7: Failed to connect to localhost port 11434');
    }
}
