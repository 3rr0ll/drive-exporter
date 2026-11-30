@props([
    'options' => [],
    'optionsExpr' => null,
    'id' => null,
    'size' => 'md',
    'direction' => 'down',
])

@php
    $buttonPadding = match ($size) {
        'sm' => 'py-1 pl-2.5 pr-7 text-xs',
        'xs' => 'py-2 pl-3 pr-9 text-xs',
        default => 'py-2 pl-3 pr-9 text-sm',
    };
    $itemPadding = in_array($size, ['sm', 'xs'], true) ? 'py-1.5 px-2.5 text-xs' : 'py-2 px-3 text-sm';
    $menuPosition = $direction === 'up' ? 'bottom-full mb-1' : 'top-full mt-1';
@endphp

<div
    x-data="{
        open: false,
        value: '',
        staticOptions: @js($options),
        get options() {
            return {{ $optionsExpr ? $optionsExpr : 'this.staticOptions' }};
        },
        get label() {
            return this.options[String(this.value)] ?? Object.values(this.options)[0] ?? '';
        },
        select(val) {
            this.value = val;
            this.open = false;
            this.$dispatch('change', val);
        }
    }"
    x-modelable="value"
    {{ $attributes->merge(['class' => 'relative']) }}
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    <button
        type="button"
        @if($id) id="{{ $id }}" @endif
        @click="open = !open"
        :aria-expanded="open"
        class="relative w-full text-left rounded-sm border border-border-strong bg-surface text-ink outline-none hover:border-slate-400 focus:border-black transition-colors cursor-pointer {{ $buttonPadding }}"
    >
        <span class="block truncate" x-text="label"></span>
        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-ink-muted">
            <svg
                class="w-3.5 h-3.5 transition-transform duration-150"
                :class="open ? 'rotate-180' : ''"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <polyline points="6 9 12 15 18 9"/>
            </svg>
        </span>
    </button>

    <div
        x-show="open"
        x-cloak
        class="absolute left-0 right-0 z-30 min-w-full bg-surface border border-border-strong rounded-sm py-1 {{ $menuPosition }}"
    >
        <template x-for="[optValue, optLabel] in Object.entries(options)" :key="optValue">
            <button
                type="button"
                @click="select(optValue)"
                class="w-full flex items-center justify-between gap-2 text-left transition-colors cursor-pointer {{ $itemPadding }}"
                :class="String(value) === String(optValue) ? 'bg-surface-muted dark:bg-neutral-800 font-medium text-ink' : 'text-ink-muted hover:bg-surface-muted dark:hover:bg-neutral-800 hover:text-ink'"
            >
                <span class="truncate" x-text="optLabel"></span>
                <svg
                    x-show="String(value) === String(optValue)"
                    class="w-3.5 h-3.5 shrink-0 text-ink"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.25"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </button>
        </template>
    </div>
</div>
