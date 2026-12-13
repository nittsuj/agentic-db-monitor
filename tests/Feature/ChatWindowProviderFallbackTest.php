<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Chat\ChatWindow;
use App\Models\AiSetting;
use App\Models\Project;
use App\Models\User;
use Generator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Livewire\Livewire;
use Prism\Prism\Enums\Provider as ProviderEnum;
use Prism\Prism\PrismManager;
use Prism\Prism\Providers\Provider;
use Prism\Prism\Streaming\EventID;
use Prism\Prism\Streaming\Events\TextDeltaEvent;
use Prism\Prism\Testing\PrismFake;
use Prism\Prism\Testing\TextResponseFake;
use Prism\Prism\Text\Request as TextRequest;
use Tests\TestCase;

class ChatWindowProviderFallbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        session(['active_project_id' => Project::factory()->create()->id]);

        AiSetting::create([
            'provider' => 'ollama',
            'model' => 'llama3.1',
            'base_url' => 'http://localhost:11434',
            'is_active' => true,
        ]);
    }

    public function test_answers_from_senopati_and_says_so_when_ollama_is_down(): void
    {
        $this->saveSenopatiKey();
        $senopati = $this->fakeProviders($this->ollamaDown());

        $component = Livewire::test(ChatWindow::class)
            ->set('input', 'How is the database doing?')
            ->call('send')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('chat_messages', ['role' => 'assistant', 'content' => 'Jawaban dari Senopati.']);
        $this->assertSame(
            'Ollama tidak bisa dihubungi, jadi jawaban ini dari penyedia cadangan Senopati ITS (qwen3:14b).',
            $component->instance()->errorMessage,
        );
        $senopati->assertCallCount(1);
    }

    public function test_shows_the_error_when_no_senopati_key_is_saved(): void
    {
        $senopati = $this->fakeProviders($this->ollamaDown());

        $component = Livewire::test(ChatWindow::class)
            ->set('input', 'How is the database doing?')
            ->call('send')
            ->assertHasNoErrors();

        $senopati->assertCallCount(0);
        $this->assertDatabaseMissing('chat_messages', ['role' => 'assistant']);
        $this->assertNotNull($component->instance()->errorMessage);
        $this->assertStringNotContainsString('cadangan', $component->instance()->errorMessage);
    }

    public function test_does_not_fall_back_once_text_was_shown(): void
    {
        $this->saveSenopatiKey();
        $senopati = $this->fakeProviders(new class extends Provider
        {
            public function stream(TextRequest $request): Generator
            {
                yield new TextDeltaEvent(id: EventID::generate(), timestamp: time(), delta: 'Sebagian jawaban', messageId: EventID::generate());

                throw new ConnectionException('cURL error 7: Failed to connect to localhost port 11434');
            }
        });

        Livewire::test(ChatWindow::class)
            ->set('input', 'How is the database doing?')
            ->call('send')
            ->assertHasNoErrors();

        $senopati->assertCallCount(0);
        $this->assertDatabaseMissing('chat_messages', ['role' => 'assistant']);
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
                return $name === 'ollama' ? $this->ollama : $this->senopati;
            }
        });

        return $senopati;
    }

    /** Ollama that is not running: every stream fails to connect. */
    private function ollamaDown(): Provider
    {
        return new class extends Provider
        {
            public function stream(TextRequest $request): Generator
            {
                throw new ConnectionException('cURL error 7: Failed to connect to localhost port 11434');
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
}
