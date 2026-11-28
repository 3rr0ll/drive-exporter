<div
    x-data="loginPage({ redirectTo: @js(route('dashboard')) })"
    class="w-full max-w-[380px]"
>
    <div class="card overflow-hidden">
        <div class="h-1 bg-[#111214]"></div>

        <div class="p-7">
            <div class="flex items-center gap-2.5 mb-6">
                <span class="inline-flex items-center justify-center w-7 h-7 bg-[#111214] text-white rounded-sm text-xs font-bold">D</span>
                <div>
                    <p class="text-xs font-semibold tracking-tight text-ink leading-none">{{ config('app.name', 'Drive Exporter') }}</p>
                    <p class="text-[11px] text-ink-muted mt-0.5">Access key required</p>
                </div>
            </div>

            <div class="mb-5">
                <h1 class="text-lg font-semibold tracking-tight text-ink">Sign in</h1>
                <p class="mt-0.5 text-xs text-ink-muted">Enter your access key to open the workspace.</p>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label for="access_key" class="input-label">Access Key</label>
                    <input
                        id="access_key"
                        name="access_key"
                        type="password"
                        x-model="accessKey"
                        :disabled="loading"
                        placeholder="••••••••••••••••"
                        autocomplete="current-password"
                        autofocus
                        class="input-field"
                    >
                    <p x-show="error" x-cloak x-text="error" class="input-error"></p>
                </div>

                <div class="flex items-center">
                    <label class="inline-flex items-center gap-2 text-xs text-ink-muted cursor-pointer select-none">
                        <input
                            type="checkbox"
                            x-model="remember"
                            :disabled="loading"
                            class="w-3.5 h-3.5 rounded-sm border-border-strong accent-black cursor-pointer"
                        >
                        <span>Remember me for 30 days</span>
                    </label>
                </div>

                <button
                    type="submit"
                    :disabled="loading"
                    class="btn-primary"
                >
                    <span x-show="!loading">Unlock</span>
                    <span x-show="loading" x-cloak class="inline-flex items-center gap-2">
                        <x-ui.spinner />
                        <span>Unlocking</span>
                    </span>
                </button>
            </form>
        </div>
    </div>
</div>
