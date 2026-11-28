@props([
    'open' => 'false',
    'title' => 'Confirm action',
    'message' => 'Are you sure you want to continue?',
    'confirmText' => 'Confirm',
    'loadingText' => 'Processing',
    'cancelText' => 'Cancel',
    'loading' => 'false',
    'onConfirm' => '',
    'onCancel' => '',
    'danger' => true,
])

<div
    x-show="{{ $open }}"
    x-cloak
    @keydown.escape.window="if ({{ $open }} && !({{ $loading }})) { {{ $onCancel }} }"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40"
    role="dialog"
    aria-modal="true"
>
    <div
        @click.outside="if (!({{ $loading }})) { {{ $onCancel }} }"
        class="card w-full max-w-sm bg-surface"
    >
        <div class="px-5 py-4 border-b border-border">
            <h3 class="text-sm font-semibold text-ink">{{ $title }}</h3>
        </div>

        <div class="px-5 py-4">
            <p class="text-xs text-ink-muted leading-relaxed" x-text="{{ $message }}"></p>
        </div>

        <div class="flex items-center justify-end gap-2 px-5 py-3 border-t border-border bg-surface-muted">
            <button
                type="button"
                @click="{{ $onCancel }}"
                :disabled="{{ $loading }}"
                class="btn-secondary"
            >
                {{ $cancelText }}
            </button>

            <button
                type="button"
                @click="{{ $onConfirm }}"
                :disabled="{{ $loading }}"
                class="inline-flex items-center justify-center gap-1.5 py-1.5 px-3.5 text-xs font-medium rounded-sm transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed {{ $danger ? 'bg-red-600 hover:bg-red-700 text-white' : 'bg-[#111111] hover:bg-neutral-800 text-white' }}"
            >
                <span x-show="!({{ $loading }})">{{ $confirmText }}</span>
                <span x-show="{{ $loading }}" x-cloak class="inline-flex items-center gap-1.5">
                    <x-ui.spinner class="w-3.5 h-3.5" />
                    <span>{{ $loadingText }}</span>
                </span>
            </button>
        </div>
    </div>
</div>
