<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

/**
 * Confirms an action with a short message in the corner of the screen. The
 * layout's script (resources/js/toasts.js) listens for the browser event.
 */
trait ShowsToasts
{
    /** @param 'ok'|'error'|'info' $tone */
    protected function toast(string $message, string $tone = 'ok'): void
    {
        $this->dispatch('toast', message: $message, tone: $tone);
    }
}
