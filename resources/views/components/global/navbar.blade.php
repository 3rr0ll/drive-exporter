<nav class="bg-surface text-ink border-b border-border px-6 h-12 flex items-center justify-between sticky top-0 z-20">
    <div class="flex items-center gap-5 h-full">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 font-semibold text-sm tracking-tight text-ink no-underline">
            <span class="inline-flex items-center justify-center w-5 h-5 bg-[#111214] text-white rounded-xs text-[11px] font-bold">D</span>
            <span>{{ config('app.name', 'Drive Exporter') }}</span>
        </a>

        <span class="h-4 w-px bg-border"></span>

        <div class="hidden sm:flex items-center gap-1 h-full">
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center h-full px-2.5 text-xs font-medium no-underline border-b-2 transition-colors {{ request()->routeIs('dashboard') ? 'border-black text-ink' : 'border-transparent text-ink-muted hover:text-ink' }}">
                Bulk Search
            </a>
            <a href="{{ route('settings') }}"
               class="inline-flex items-center h-full px-2.5 text-xs font-medium no-underline border-b-2 transition-colors {{ request()->routeIs('settings*') ? 'border-black text-ink' : 'border-transparent text-ink-muted hover:text-ink' }}">
                Settings
            </a>
        </div>
    </div>
</nav>
