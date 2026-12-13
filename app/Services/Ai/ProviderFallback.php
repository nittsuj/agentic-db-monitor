<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Prism\Prism\Exceptions\PrismException;
use Prism\Prism\Exceptions\PrismProviderOverloadedException;
use Throwable;

/**
 * When the active AI provider is down (no connection, timeout, 5xx), a reply
 * can be retried once on a backup provider: by default the ITS Senopati
 * gateway (P11 challenge 3). A wrong key or an unknown model is a setup
 * problem, not an outage, so those never fall back.
 */
final class ProviderFallback
{
    private const LABELS = [
        AiProviderConfig::OPENAI_COMPATIBLE => 'Senopati ITS',
        'ollama' => 'Ollama',
        'openai' => 'OpenAI',
        'groq' => 'Groq',
        'dahl' => 'Dahl',
    ];

    /**
     * The backup provider's config when $exception means the provider in
     * $failed could not be reached, or null when the reply should just fail.
     *
     * @param  array{provider: string, model: string, base_url: string, prism: string, api_key: string}  $failed
     * @return array{provider: string, model: string, base_url: string, prism: string, api_key: string}|null
     */
    public function for(array $failed, Throwable $exception): ?array
    {
        if (! self::isUnreachable($exception)) {
            return null;
        }

        $provider = (string) config('llm-hub.fallback_provider');

        if ($provider === '' || $provider === $failed['provider'] || ! AiProviderConfig::isValidProvider($provider)) {
            return null;
        }

        $backup = $this->configFor($provider);

        if (AiProviderConfig::apiKeyRequired($provider) && $backup['api_key'] === '') {
            return null;
        }

        // Never the prompt or a key: only which providers were involved.
        Log::warning('LLM provider unreachable, falling back.', [
            'from' => $failed['provider'],
            'to' => $backup['provider'],
            'exception' => $exception::class,
        ]);

        return $backup;
    }

    /**
     * True when the failure means "the server is down or unreachable", looking
     * through wrapped exceptions too.
     */
    public static function isUnreachable(Throwable $exception): bool
    {
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof ConnectionException || $current instanceof PrismProviderOverloadedException) {
                return true;
            }

            if ($current instanceof PrismException && $current->httpStatus !== null && $current->httpStatus >= 500) {
                return true;
            }

            $message = strtolower($current->getMessage());

            foreach (['timed out', 'connection refused', 'failed to connect', 'could not resolve host'] as $sign) {
                if (str_contains($message, $sign)) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function label(string $provider): string
    {
        return self::LABELS[$provider] ?? $provider;
    }

    /**
     * The saved settings for $provider (active or not), else its defaults.
     *
     * @return array{provider: string, model: string, base_url: string, prism: string, api_key: string}
     */
    private function configFor(string $provider): array
    {
        $setting = AiSetting::where('provider', $provider)->latest('updated_at')->first();

        if ($setting !== null) {
            return AiProviderConfig::resolve($setting);
        }

        $defaults = AiProviderConfig::defaults($provider);

        return [
            'provider' => $provider,
            'model' => $defaults['model'],
            'base_url' => $defaults['base_url'],
            'prism' => AiProviderConfig::prismProvider($provider),
            'api_key' => '',
        ];
    }
}
