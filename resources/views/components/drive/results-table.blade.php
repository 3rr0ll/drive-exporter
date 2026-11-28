<div x-show="hasSearched" x-cloak class="w-full">
    <p x-show="error" x-cloak x-text="error" class="input-error mb-3"></p>

    <div class="card w-full">
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 border-b border-border bg-surface">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-sm font-semibold tracking-tight text-ink">Bulk Search</h1>
                <span class="h-3.5 w-px bg-border"></span>
                <span class="text-xs font-medium text-ink-muted tabular-nums" x-text="`${total} ${total === 1 ? 'target' : 'targets'}`"></span>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="hasSearched = false"
                    class="btn-secondary"
                >
                    &larr; Edit targets
                </button>

                <button
                    type="button"
                    @click="exportZip"
                    :disabled="exporting || results.length === 0"
                    class="btn-primary-inline py-1.5 px-3.5 text-xs"
                >
                    <span x-show="!exporting">Export ZIP</span>
                    <span x-show="exporting" x-cloak class="inline-flex items-center gap-1.5">
                        <x-ui.spinner class="w-3.5 h-3.5" />
                        <span>Exporting</span>
                    </span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-12 text-right">#</th>
                        <th class="w-56">Domain</th>
                        <th>Backlinks</th>
                        <th>Overview</th>
                        <th class="w-44">Category</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="results.length === 0">
                        <tr>
                            <td colspan="5" class="py-10 text-center text-xs text-ink-muted">
                                No matching domains found for the current filters.
                            </td>
                        </tr>
                    </template>

                    <template x-for="(row, index) in paginatedResults" :key="row.domain">
                        <tr>
                            <td class="text-right text-slate-400 tabular-nums" x-text="pageStart + index + 1"></td>
                            <td class="font-medium text-ink whitespace-nowrap" x-text="row.domain"></td>
                            <td class="text-ink-muted font-mono max-w-0 truncate">
                                <template x-if="row.backlinks?.exists">
                                    <span :title="row.backlinks.file_name" x-text="row.backlinks.file_name"></span>
                                </template>
                                <template x-if="!row.backlinks?.exists">
                                    <span class="text-slate-300 font-sans">&mdash;</span>
                                </template>
                            </td>
                            <td class="text-ink-muted font-mono max-w-0 truncate">
                                <template x-if="row.overview?.exists">
                                    <span :title="row.overview.file_name" x-text="row.overview.file_name"></span>
                                </template>
                                <template x-if="!row.overview?.exists">
                                    <span class="text-slate-300 font-sans">&mdash;</span>
                                </template>
                            </td>
                            <td class="text-ink-muted whitespace-nowrap" x-text="row.backlinks?.category || row.overview?.category || '—'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div
            x-show="results.length > 0"
            class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 border-t border-border bg-surface-muted text-xs text-ink-muted"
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
                <span class="tabular-nums" x-text="`Showing ${pageStart + 1}–${pageEnd} of ${results.length}`"></span>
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
