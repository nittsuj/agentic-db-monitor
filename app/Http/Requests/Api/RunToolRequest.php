<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Only checks the token's ability. The tool's own parameters are validated by
 * the ToolRegistry, against the rules in its $tools entry, so the chat and
 * the API share one set of rules.
 */
class RunToolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->tokenCan('tools:run');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
