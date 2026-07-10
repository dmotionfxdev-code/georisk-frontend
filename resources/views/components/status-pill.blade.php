{{--
    A generic version of Wave 0's <x-status-chip> (which is typed to
    AssessmentStatus specifically). This one takes a plain label + tone
    string so DataTable rows for Users/WorkflowTemplates/anything else
    can reuse the same visual chip without needing their own enum wired
    into StatusChip's constructor. StatusChip itself is untouched.
--}}
@php
    $toneClasses = match ($tone) {
        'amber' => 'border-status-amber text-status-amber',
        'green' => 'border-status-green text-status-green',
        'red' => 'border-status-red text-status-red',
        'dim' => 'border-status-dim text-status-dim opacity-70',
        default => 'border-status-neutral text-status-neutral',
    };
@endphp

<span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 font-mono text-xs font-semibold {{ $toneClasses }}">
    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
    {{ $label }}
</span>
