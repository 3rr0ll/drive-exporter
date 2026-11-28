<form x-show="!hasSearched" @submit.prevent="analyze" class="max-w-3xl mx-auto pt-6">
    <div class="text-center mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-ink">Bulk Search</h1>
        <p class="mt-1.5 text-sm text-ink-muted">Search and export Google Drive files for hundreds of domains in seconds.</p>
    </div>

    <div class="card p-6">
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="domains" class="input-label mb-0">Target URLs</label>
                <span class="text-xs text-ink-muted tabular-nums" x-text="`${domainCount} ${domainCount === 1 ? 'target' : 'targets'}`"></span>
            </div>

            <textarea
                id="domains"
                rows="8"
                x-model="domainsText"
                :disabled="loading"
                placeholder="Enter URLs separated by a new line"
                class="input-field font-mono text-xs leading-relaxed resize-y"
            ></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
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

        <p x-show="error" x-cloak x-text="error" class="input-error mt-4"></p>
    </div>

    <div class="mt-5 text-center">
        <button
            type="submit"
            :disabled="loading || domainCount === 0"
            class="btn-primary-inline px-7 py-2.5"
        >
            <span x-show="!loading">Search</span>
            <span x-show="loading" x-cloak class="inline-flex items-center gap-2">
                <x-ui.spinner />
                <span>Searching</span>
            </span>
        </button>
    </div>
</form>
