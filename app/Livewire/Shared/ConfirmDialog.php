<?php

namespace App\Livewire\Shared;

use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The one destructive-action modal (Wave 0 spec §2) — mounted once in
 * the authenticated layout. Any component opens it by dispatching
 * `open-confirm`; ConfirmDialog dispatches the caller's own named event
 * back out on confirm, so the caller never has to know ConfirmDialog's
 * internals, only the event name it asked to be told about.
 *
 * `requireTypedConfirmation` exists for the one genuinely irreversible
 * action in the whole platform (finalizing a report, Wave 7) — every
 * other use is a plain "are you sure?".
 */
class ConfirmDialog extends Component
{
    public bool $open = false;

    public string $title = '';

    public string $body = '';

    public string $confirmLabel = 'Confirm';

    public string $confirmEvent = '';

    /** @var array<string, mixed> */
    public array $confirmPayload = [];

    public bool $requireTypedConfirmation = false;

    public string $typedConfirmationText = '';

    public string $typedInput = '';

    #[On('open-confirm')]
    public function openDialog(
        string $title,
        string $body,
        string $confirmEvent,
        string $confirmLabel = 'Confirm',
        bool $requireTypedConfirmation = false,
        string $typedConfirmationText = '',
        array $confirmPayload = [],
    ): void {
        $this->title = $title;
        $this->body = $body;
        $this->confirmEvent = $confirmEvent;
        $this->confirmLabel = $confirmLabel;
        $this->requireTypedConfirmation = $requireTypedConfirmation;
        $this->typedConfirmationText = $typedConfirmationText;
        $this->confirmPayload = $confirmPayload;
        $this->typedInput = '';
        $this->open = true;
    }

    public function canConfirm(): bool
    {
        if (! $this->requireTypedConfirmation) {
            return true;
        }

        return $this->typedInput === $this->typedConfirmationText;
    }

    public function confirm(): void
    {
        if (! $this->canConfirm()) {
            return;
        }

        $this->dispatch($this->confirmEvent, ...$this->confirmPayload);
        $this->close();
    }

    public function cancel(): void
    {
        $this->dispatch('confirm-cancelled');
        $this->close();
    }

    private function close(): void
    {
        $this->open = false;
        $this->typedInput = '';
    }

    public function render()
    {
        return view('components.confirm-dialog');
    }
}
