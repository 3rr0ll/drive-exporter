<div x-show="hasSearched" x-cloak class="w-full">
    <p x-show="error" x-cloak x-text="error" class="input-error mb-3"></p>

    <div class="card w-full">
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 border-b border-border bg-surface">
            <div class="flex items-center gap-2.5">
                <h1 class="text-sm font-semibold tracking-tight text-ink">Results</h1>
                <span
                    class="inline-flex items-center px-2 py-0.5 text-[11px] font-medium rounded-sm bg-surface-muted border border-border text-ink-muted tabular-nums"
                    x-text="`${filteredResults.length} / ${total}`"
                ></span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.select
                    size="sm"
                    class="w-44"
                    x-model="tableFilter"
                    @change="currentPage = 1"
                    options-expr="tableFilterOptions"
                />

                <x-ui.select
                    size="sm"
                    class="w-40"
                    x-model="tableCategory"
                    @change="currentPage = 1"
                    :options="[
                        '' => 'All categories',
                        'Daily Spamcheck' => 'Daily Spamcheck',
                        'Marketplace' => 'Marketplace',
                        'Preparing' => 'Preparing',
                    ]"
                />

                <x-ui.select
                    size="sm"
                    class="w-44"
                    x-model="sortOption"
                    @change="applySortOption($event.detail)"
                    :options="[
                        '' => 'Sort: Default',
                        'domain:asc' => 'Domain (A → Z)',
                        'domain:desc' => 'Domain (Z → A)',
                        'category:asc' => 'Category (A → Z)',
                        'category:desc' => 'Category (Z → A)',
                        'date:desc' => 'Newest date first',
                        'date:asc' => 'Oldest date first',
                    ]"
                />

                <span class="hidden sm:inline-block h-4 w-px bg-border mx-0.5"></span>

                <button
                    type="button"
                    @click="clear"
                    class="btn-secondary py-1.5 px-3 text-xs"
                >
                    Make another search
                </button>

                <div
                    x-data="{ open: false }"
                    @click.outside="open = false"
                    @keydown.escape.window="open = false"
                    class="relative"
                >
                    <button
                        type="button"
                        @click="type === 'all' ? (open = !open) : exportZip(type)"
                        :disabled="exporting || results.length === 0"
                        :aria-expanded="type === 'all' ? open : false"
                        class="btn-primary-inline py-1.5 px-3.5 text-xs"
                    >
                        <span x-show="!exporting" class="inline-flex items-center gap-1.5">
                            <span>Export</span>
                            <svg
                                x-show="type === 'all'"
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
                        <span x-show="exporting" x-cloak class="inline-flex items-center gap-1.5">
                            <x-ui.spinner class="w-3.5 h-3.5" />
                            <span>Exporting</span>
                        </span>
                    </button>

                    <div
                        x-show="open && type === 'all'"
                        x-cloak
                        class="absolute right-0 top-full mt-1 z-30 w-64 bg-surface border border-border-strong rounded-sm py-1"
                    >
                        <button
                            x-show="type === 'all'"
                            type="button"
                            @click="open = false; exportZip('all')"
                            class="w-full text-left px-3 py-1.5 text-xs text-ink hover:bg-surface-muted dark:hover:bg-neutral-800 transition-colors cursor-pointer"
                        >
                            All files
                        </button>
                        <button
                            x-show="type === 'all'"
                            type="button"
                            @click="open = false; exportZip('both')"
                            class="w-full text-left px-3 py-1.5 text-xs text-ink hover:bg-surface-muted dark:hover:bg-neutral-800 transition-colors cursor-pointer"
                        >
                            Domains with Backlinks &amp; Overview only
                        </button>
                        <button
                            x-show="type === 'all' || type === 'overview'"
                            type="button"
                            @click="open = false; exportZip('overview')"
                            class="w-full text-left px-3 py-1.5 text-xs text-ink hover:bg-surface-muted dark:hover:bg-neutral-800 transition-colors cursor-pointer"
                        >
                            Overview only
                        </button>
                        <button
                            x-show="type === 'all' || type === 'backlinks'"
                            type="button"
                            @click="open = false; exportZip('backlinks')"
                            class="w-full text-left px-3 py-1.5 text-xs text-ink hover:bg-surface-muted dark:hover:bg-neutral-800 transition-colors cursor-pointer"
                        >
                            Backlinks only
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto overflow-y-auto max-h-[calc(100vh-12.5rem)]">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-12 text-right">#</th>
                        <th class="w-56">
                            <div class="flex items-center gap-2">
                                <button type="button" @click="toggleSort('domain')" class="inline-flex items-center gap-1 uppercase tracking-wider hover:text-ink cursor-pointer">
                                    <span>Domain</span>
                                    <span class="text-[10px]" x-text="sortBy === 'domain' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'"></span>
                                </button>
                                <button
                                    type="button"
                                    @click="copyDomains"
                                    :disabled="filteredResults.length === 0"
                                    title="Copy all matching domains"
                                    aria-label="Copy all matching domains"
                                    class="btn-secondary px-2 py-0.5 normal-case tracking-normal"
                                >
                                    Copy all
                                </button>
                            </div>
                        </th>
                        <th class="w-44">
                            <button type="button" @click="toggleSort('category')" class="inline-flex items-center gap-1 uppercase tracking-wider hover:text-ink cursor-pointer">
                                <span>Category</span>
                                <span class="text-[10px]" x-text="sortBy === 'category' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'"></span>
                            </button>
                        </th>
                        <th x-show="type === 'all' || type === 'overview'">
                            <button type="button" @click="toggleSort('overview')" class="inline-flex items-center gap-1 uppercase tracking-wider hover:text-ink cursor-pointer">
                                <span>Overview</span>
                                <span class="text-[10px]" x-text="sortBy === 'overview' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'"></span>
                            </button>
                        </th>
                        <th x-show="type === 'all' || type === 'backlinks'">
                            <button type="button" @click="toggleSort('backlinks')" class="inline-flex items-center gap-1 uppercase tracking-wider hover:text-ink cursor-pointer">
                                <span>Backlinks</span>
                                <span class="text-[10px]" x-text="sortBy === 'backlinks' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'"></span>
                            </button>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="filteredResults.length === 0">
                        <tr>
                            <td :colspan="type === 'all' ? 5 : 4" class="py-12 text-center text-xs text-ink-muted">
                                No matching domains found for the current filters.
                            </td>
                        </tr>
                    </template>

                    <template x-for="(row, index) in paginatedResults" :key="`${row.domain}-${row.date || index}`">
                        <tr>
                            <td class="text-right text-xs text-ink-muted/60 tabular-nums" x-text="pageStart + index + 1"></td>
                            <td class="font-medium text-ink whitespace-nowrap" x-text="row.domain"></td>
                            <td class="whitespace-nowrap">
                                <template x-if="row.backlinks?.category || row.overview?.category">
                                    <span class="badge-category">
                                        <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="categoryDotClass(row.backlinks?.category || row.overview?.category)"></span>
                                        <span x-text="row.backlinks?.category || row.overview?.category"></span>
                                    </span>
                                </template>
                                <template x-if="!(row.backlinks?.category || row.overview?.category)">
                                    <span class="text-slate-300 dark:text-neutral-700">&mdash;</span>
                                </template>
                            </td>
                            <td x-show="type === 'all' || type === 'overview'" class="text-xs text-ink-muted">
                                <template x-if="row.overview?.exists">
                                    <span class="break-all leading-relaxed" x-text="row.overview.file_name"></span>
                                </template>
                                <template x-if="!row.overview?.exists">
                                    <span class="text-slate-300 dark:text-neutral-700">&mdash;</span>
                                </template>
                            </td>
                            <td x-show="type === 'all' || type === 'backlinks'" class="text-xs text-ink-muted">
                                <template x-if="row.backlinks?.exists">
                                    <span class="break-all leading-relaxed" x-text="row.backlinks.file_name"></span>
                                </template>
                                <template x-if="!row.backlinks?.exists">
                                    <span class="text-slate-300 dark:text-neutral-700">&mdash;</span>
                                </template>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div
            x-show="filteredResults.length > 0"
            class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 border-t border-border bg-surface-muted text-xs text-ink-muted"
        >
            <div class="flex items-center gap-2">
                <span>Show</span>
                <x-ui.select
                    size="sm"
                    direction="up"
                    class="w-20"
                    x-model="perPage"
                    @change="setPerPage($event.detail)"
                    :options="[
                        '25' => '25',
                        '50' => '50',
                        '100' => '100',
                        '200' => '200',
                        '0' => 'All',
                    ]"
                />
                <span>per page</span>
                <span class="text-border-strong mx-1">|</span>
                <span class="tabular-nums" x-text="`Showing ${pageStart + 1}–${pageEnd} of ${filteredResults.length}`"></span>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="prevPage"
                    :disabled="currentPage <= 1"
                    class="btn-secondary py-1 px-2.5"
                >
                    &larr; Prev
                </button>
                <span class="tabular-nums" x-text="`Page ${currentPage} of ${totalPages}`"></span>
                <button
                    type="button"
                    @click="nextPage"
                    :disabled="currentPage >= totalPages"
                    class="btn-secondary py-1 px-2.5"
                >
                    Next &rarr;
                </button>
            </div>
        </div>
    </div>
</div>
