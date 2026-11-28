<form x-show="!hasSearched" @submit.prevent="analyze" class="max-w-3xl mx-auto pt-6">
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-ink">Bulk Search</h1>
        <p class="mt-1 text-sm text-ink-muted">Search and export Google Drive files for your target domains.</p>
    </div>

    <div class="card">
        <div class="flex items-center justify-between px-5 py-2.5 border-b border-border bg-surface-muted">
            <label for="domains" class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Target Domains</label>
            <span
                class="inline-flex items-center px-2 py-0.5 text-[11px] font-medium rounded-sm bg-surface border border-border text-ink-muted tabular-nums"
                x-text="`${domainCount} ${domainCount === 1 ? 'target' : 'targets'}`"
            ></span>
        </div>

        <div class="p-5 space-y-4">
            <textarea
                id="domains"
                rows="8"
                x-model="domainsText"
                :disabled="loading"
                placeholder="Enter domains separated by a new line&#10;example.com&#10;ahrefs.com"
                class="input-field font-mono text-xs leading-relaxed resize-y"
            ></textarea>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div>
                    <label for="drive_type" class="input-label">File type</label>
                    <x-ui.select
                        id="drive_type"
                        x-model="type"
                        :options="[
                            'all' => 'All types',
                            'backlinks' => 'Backlinks',
                            'overview' => 'Overview',
                        ]"
                    />
                </div>

                <div>
                    <label for="drive_category" class="input-label">Folder category</label>
                    <x-ui.select
                        id="drive_category"
                        x-model="category"
                        :options="[
                            '' => 'All categories',
                            'Daily Spamcheck' => 'Daily Spamcheck',
                            'Marketplace' => 'Marketplace',
                            'Preparing Domains' => 'Preparing Domains',
                        ]"
                    />
                </div>
            </div>

            <p x-show="error" x-cloak x-text="error" class="input-error"></p>
        </div>

        <div class="flex items-center justify-between px-5 py-3 border-t border-border bg-surface-muted">
            <button
                type="button"
                @click="clear"
                :disabled="loading || !domainsText"
                class="btn-secondary"
            >
                Clear
            </button>

            <button
                type="submit"
                :disabled="loading || domainCount === 0"
                class="btn-primary-inline px-6"
            >
                <span x-show="!loading">Search</span>
                <span x-show="loading" x-cloak class="inline-flex items-center gap-2">
                    <x-ui.spinner />
                    <span>Searching</span>
                </span>
            </button>
        </div>
    </div>
</form>
