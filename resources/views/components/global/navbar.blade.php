<nav class="bg-surface text-ink border-b border-border px-6 h-12 flex items-center justify-between sticky top-0 z-20">
    <div class="flex items-center gap-5 h-full">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 font-semibold text-sm tracking-tight text-ink no-underline">
            <span class="inline-flex items-center justify-center w-5 h-5 bg-[#111214] dark:bg-white text-white dark:text-[#111214] rounded-xs text-[11px] font-bold">D</span>
            <span>{{ config('app.name', 'Drive Exporter') }}</span>
        </a>

        <span class="h-4 w-px bg-border"></span>

        <div class="hidden sm:flex items-center gap-1 h-full">
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center h-full px-2.5 text-xs font-medium no-underline border-b-2 transition-colors {{ request()->routeIs('dashboard') ? 'border-black dark:border-white text-ink' : 'border-transparent text-ink-muted hover:text-ink' }}">
                Bulk Search
            </a>
            <a href="{{ route('settings') }}"
               class="inline-flex items-center h-full px-2.5 text-xs font-medium no-underline border-b-2 transition-colors {{ request()->routeIs('settings*') ? 'border-black dark:border-white text-ink' : 'border-transparent text-ink-muted hover:text-ink' }}">
                Settings
            </a>
        </div>
    </div>

    <div
        x-data="{
            dark: document.documentElement.classList.contains('dark'),
            toggle() {
                this.dark = !this.dark;
                document.documentElement.classList.toggle('dark', this.dark);
                localStorage.setItem('theme', this.dark ? 'dark' : 'light');
            }
        }"
        class="flex items-center gap-2"
    >
        <button
            type="button"
            @click="toggle"
            class="p-1 text-ink-muted hover:text-ink transition-colors cursor-pointer"
            :title="dark ? 'Switch to light mode' : 'Switch to dark mode'"
            aria-label="Toggle dark mode"
        >
            <svg x-show="!dark" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
            </svg>
            <svg x-show="dark" x-cloak class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="5"/>
                <line x1="12" y1="1" x2="12" y2="3"/>
                <line x1="12" y1="21" x2="12" y2="23"/>
                <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/>
                <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
                <line x1="1" y1="12" x2="3" y2="12"/>
                <line x1="21" y1="12" x2="23" y2="12"/>
                <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/>
                <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
            </svg>
        </button>
    </div>
</nav>
