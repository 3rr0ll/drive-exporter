@php
    $initialToasts = [];
    if (session('google_status')) {
        $initialToasts[] = ['type' => 'success', 'message' => session('google_status')];
    }
    if (session('status')) {
        $initialToasts[] = ['type' => 'success', 'message' => session('status')];
    }
    if (session('google_error')) {
        $initialToasts[] = ['type' => 'error', 'message' => session('google_error')];
    }
    if (session('error')) {
        $initialToasts[] = ['type' => 'error', 'message' => session('error')];
    }
@endphp

<div
    x-data="{
        toasts: [],
        init() {
            const initial = @js($initialToasts);
            initial.forEach((t) => this.push(t.message, t.type));
        },
        push(message, type = 'success') {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, message, type });
            window.setTimeout(() => this.dismiss(id), 4000);
        },
        dismiss(id) {
            this.toasts = this.toasts.filter((t) => t.id !== id);
        }
    }"
    @toast.window="push($event.detail.message, $event.detail.type || 'success')"
    class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 w-80 pointer-events-none"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            class="pointer-events-auto flex items-start justify-between gap-3 px-4 py-3 border bg-surface text-xs"
            :class="toast.type === 'error' ? 'border-red-300 text-red-700' : 'border-border-strong text-ink'"
        >
            <div class="flex items-center gap-2">
                <span
                    class="w-1.5 h-1.5 rounded-full shrink-0"
                    :class="toast.type === 'error' ? 'bg-red-500' : 'bg-emerald-500'"
                ></span>
                <span class="font-medium leading-snug" x-text="toast.message"></span>
            </div>

            <button
                type="button"
                @click="dismiss(toast.id)"
                class="text-slate-400 hover:text-ink leading-none cursor-pointer"
                aria-label="Dismiss"
            >
                &times;
            </button>
        </div>
    </template>
</div>
