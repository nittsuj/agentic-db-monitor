<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiChatLog;
use App\Models\AiSetting;
use App\Models\User;
use Generator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Laravel\Sanctum\Sanctum;
use Prism\Prism\Enums\Provider as ProviderEnum;
use Prism\Prism\Exceptions\PrismException;
use Prism\Prism\PrismManager;
use Prism\Prism\Providers\Provider;
use Prism\Prism\Streaming\EventID;
use Prism\Prism\Streaming\Events\TextDeltaEvent;
use Prism\Prism\Testing\PrismFake;
use Prism\Prism\Testing\TextResponseFake;
use Prism\Prism\Text\Request as TextRequest;
use Prism\Prism\Text\Response as TextResponse;
use Tests\TestCase;
use Throwable;

class ChatAiFallbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create(), ['chat:ai']);

        AiSetting::create([
            'provider' => 'ollama',
            'model' => 'llama3.1',
            'base_url' => 'http://localhost:11434',
            'is_active' => true,
        ]);
    }

    public function test_answers_from_senopati_when_ollama_is_down(): void
    {
        $this->saveSenopatiKey();
        $senopati = $this->fakeProviders($this->failing($this->ollamaDown()));

        $this->postJson('/api/chat-ai', ['prompt' => 'Apa itu indeks?'])
            ->assertCreated()
            ->assertJsonPath('data.ai_response', 'Jawaban dari Senopati.')
            ->assertJsonPath('data.model_used', 'qwen3:14b');

        $senopati->assertProviderConfig(['api_key' => 'its-key', 'url' => 'https://senopati.its.ac.id/llm-gateway/v1']);
        $log = AiChatLog::sole();
        $this->assertSame('openai_compatible', $log->provider);
        $this->assertSame(AiChatLog::STATUS_SUCCESS, $log->status);
    }

    public function test_streams_from_senopati_when_ollama_is_down(): void
    {
        $this->saveSenopatiKey();
        $this->fakeProviders($this->failing(PrismException::providerResponseError('Bad gateway', 502)));

        $body = $this->post('/api/chat-ai/stream', ['prompt' => 'Apa itu indeks?'], ['Accept' => 'text/event-stream'])
            ->streamedContent();

        $this->assertStringContainsString('event: done', $body);
        $this->assertStringContainsString('Jawaban dari Senopati.', $body);
        $this->assertStringNotContainsString('event: error', $body);
        $this->assertSame('openai_compatible', AiChatLog::sole()->provider);
    }

    public function test_a_setup_error_does_not_fall_back(): void
    {
        $this->saveSenopatiKey();
        $senopati = $this->fakeProviders($this->failing(PrismException::providerResponseError('model not found', 404)));

        $this->postJson('/api/chat-ai', ['prompt' => 'Apa itu indeks?'])->assertStatus(502);

        $senopati->assertCallCount(0);
        $this->assertSame('ollama', AiChatLog::sole()->provider);
    }

    public function test_does_not_fall_back_without_a_senopati_key(): void
    {
        $senopati = $this->fakeProviders($this->failing($this->ollamaDown()));

        $this->postJson('/api/chat-ai', ['prompt' => 'Apa itu indeks?'])->assertStatus(503);

        $senopati->assertCallCount(0);
        $this->assertSame('ollama', AiChatLog::sole()->provider);
    }

    public function test_reports_the_backup_error_when_both_are_down(): void
    {
        $this->saveSenopatiKey();
        $down = $this->failing($this->ollamaDown());

        app()->instance(PrismManager::class, new class($down) extends PrismManager
        {
            public function __construct(private readonly Provider $down) {}

            public function resolve(ProviderEnum|string $name, array $providerConfig = []): Provider
            {
                return $this->down;
            }
        });

        $this->postJson('/api/chat-ai', ['prompt' => 'Apa itu indeks?'])->assertStatus(503);

        $log = AiChatLog::sole();
        $this->assertSame(AiChatLog::STATUS_FAILED, $log->status);
        $this->assertSame('openai_compatible', $log->provider);
    }

    public function test_does_not_fall_back_once_text_was_streamed(): void
    {
        $this->saveSenopatiKey();
        $halfway = new class($this->ollamaDown()) extends Provider
        {
            public function __construct(private readonly Throwable $failure) {}

            public function stream(TextRequest $request): Generator
            {
                yield new TextDeltaEvent(id: EventID::generate(), timestamp: time(), delta: 'Sebagian jawaban', messageId: EventID::generate());

                throw $this->failure;
            }
        };
        $senopati = $this->fakeProviders($halfway);

        $body = $this->post('/api/chat-ai/stream', ['prompt' => 'Apa itu indeks?'], ['Accept' => 'text/event-stream'])
            ->streamedContent();

        $this->assertStringContainsString('Sebagian jawaban', $body);
        $this->assertStringContainsString('event: error', $body);
        $senopati->assertCallCount(0);
    }

    /** Prism driver "ollama" is $ollama; every other driver is Senopati. */
    private function fakeProviders(Provider $ollama): PrismFake
    {
        $senopati = new PrismFake([TextResponseFake::make()->withText('Jawaban dari Senopati.')]);

        app()->instance(PrismManager::class, new class($ollama, $senopati) extends PrismManager
        {
            public function __construct(private readonly Provider $ollama, private readonly PrismFake $senopati) {}

            public function resolve(ProviderEnum|string $name, array $providerConfig = []): Provider
            {
                if ($name === 'ollama') {
                    return $this->ollama;
                }

                $this->senopati->setProviderConfig($providerConfig);

                return $this->senopati;
            }
        });

        return $senopati;
    }

    /** A provider whose every call throws $failure. */
    private function failing(Throwable $failure): Provider
    {
        return new class($failure) extends Provider
        {
            public function __construct(private readonly Throwable $failure) {}

            public function text(TextRequest $request): TextResponse
            {
                throw $this->failure;
            }

            public function stream(TextRequest $request): Generator
            {
                throw $this->failure;
            }
        };
    }

    private function saveSenopatiKey(): void
    {
        AiSetting::create([
            'provider' => 'openai_compatible',
            'model' => 'qwen3:14b',
            'base_url' => 'https://senopati.its.ac.id/llm-gateway/v1',
            'api_key' => 'its-key',
            'is_active' => false,
        ]);
    }

    private function ollamaDown(): ConnectionException
    {
        return new ConnectionException('cURL error 7: Failed to connect to localhost port 11434');
    }
}
