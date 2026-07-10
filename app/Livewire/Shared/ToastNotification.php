<?php

namespace App\Livewire\Shared;

use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Mounted once at the layout root (Wave 0 spec §2). Listens for the
 * global `toast` event any component may dispatch — surfaces the
 * backend's own error text verbatim ("USGS is not configured (no
 * base_url set)."), never a generic "Something went wrong."
 */
class ToastNotification extends Component
{
    /** @var list<array{id: string, severity: string, message: string}> */
    public array $toasts = [];

    #[On('toast')]
    public function push(string $message, string $severity = 'info'): void
    {
        $this->toasts[] = [
            'id' => (string) Str::uuid(),
            'severity' => $severity,
            'message' => $message,
        ];
    }

    public function dismiss(string $id): void
    {
        $this->toasts = array_values(array_filter($this->toasts, fn ($t) => $t['id'] !== $id));
    }

    public function render()
    {
        return view('components.toast-notification');
    }
}
