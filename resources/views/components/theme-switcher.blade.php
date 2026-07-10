{{--
    Alpine-only — no Livewire round trip to flip a color scheme (Wave 0
    spec §4/conventions). Toggling flips the `dark` class immediately for
    instant feedback, then posts the choice to /theme so the *next* full
    page load already carries it server-side — no flash of the wrong
    theme on reload.
--}}
<button
    type="button"
    x-data
    x-on:click="
        document.documentElement.classList.toggle('dark');
        const isDark = document.documentElement.classList.contains('dark');
        fetch('{{ route('theme.set') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ theme: isDark ? 'dark' : 'light' }),
        });
    "
    class="flex h-9 w-9 items-center justify-center rounded-md border border-line text-ink-dim hover:bg-surface-sunken hover:text-ink"
    aria-label="Toggle light and dark theme"
>
    <span class="dark:hidden">☾</span>
    <span class="hidden dark:inline">☀</span>
</button>
