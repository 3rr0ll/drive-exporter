<nav class="bg-surface border-b border-border px-6 h-12 flex items-center justify-between sticky top-0 z-20">
    <div class="flex items-center gap-6 h-full">
        <a href="{{ route('dashboard') }}" class="font-bold text-sm tracking-tight text-ink no-underline">
            {{ config('app.name', 'Drive Exporter') }}
        </a>

        <div class="hidden sm:flex items-center gap-4 h-full">
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center h-full text-xs font-medium no-underline border-b-2 transition-colors {{ request()->routeIs('dashboard') ? 'border-black text-ink' : 'border-transparent text-ink-muted hover:text-ink' }}">
                Bulk Search
            </a>
            <a href="{{ route('settings.env.index') }}"
               class="inline-flex items-center h-full text-xs font-medium no-underline border-b-2 transition-colors {{ request()->routeIs('settings.env.*') ? 'border-black text-ink' : 'border-transparent text-ink-muted hover:text-ink' }}">
                Env Variables
            </a>
        </div>
    </div>
</nav>
