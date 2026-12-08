import driveApi from '../api/driveApi.js';

export function dashboardPage({ googleAuthUrl = '/google/auth' } = {}) {
    return {
        googleAuthUrl,
        googleConnected: false,
        googleLoading: true,

        domainsText: '',
        type: 'all',
        status: 'all',
        category: '',
        categories: [],
        exportOption: 'all',

        loading: false,
        exporting: false,
        error: '',
        hasSearched: false,
        total: 0,
        results: [],

        currentPage: 1,
        perPage: 50,
        tableFilter: 'all',
        tableCategory: '',
        sortBy: '',
        sortDir: 'asc',
        sortOption: '',

        async init() {
            await Promise.all([
                this.fetchGoogleStatus(),
                this.fetchCategories(),
            ]);
        },

        async fetchCategories() {
            try {
                const data = await driveApi.getCategories();
                this.categories = Array.isArray(data?.categories) ? data.categories : [];
            } catch {
                this.categories = [];
            }
        },

        get categoryOptions() {
            const options = { '': 'All categories' };
            for (const cat of this.categories) {
                options[cat] = cat;
            }
            return options;
        },

        get parsedDomains() {
            return this.domainsText
                .split(/[\r\n,]+/)
                .map((d) => d.trim())
                .filter(Boolean);
        },

        get domainCount() {
            return this.parsedDomains.length;
        },

        get statusCounts() {
            return this.results.reduce(
                (acc, row) => {
                    if (row.status === 'found') acc.found++;
                    else if (row.status === 'partial') acc.partial++;
                    else acc.missing++;
                    return acc;
                },
                { found: 0, partial: 0, missing: 0 },
            );
        },

        get tableFilterOptions() {
            if (this.type === 'backlinks') {
                return {
                    all: 'All results',
                    backlinks: 'Has Backlinks',
                    missing: 'Missing',
                };
            }

            if (this.type === 'overview') {
                return {
                    all: 'All results',
                    overview: 'Has Overview',
                    missing: 'Missing',
                };
            }

            return {
                all: 'All results',
                both: 'Backlinks & Overview',
                partial: 'Partial',
                backlinks: 'Has Backlinks',
                overview: 'Has Overview',
                missing: 'Missing',
            };
        },

        get filteredResults() {
            const cat = this.tableCategory.trim().toLowerCase();

            return this.results.filter((row) => {
                const hasBacklinks = Boolean(row.backlinks?.exists);
                const hasOverview = Boolean(row.overview?.exists);

                if (this.tableFilter === 'both' && !(hasBacklinks && hasOverview)) {
                    return false;
                }
                if (this.tableFilter === 'partial' && hasBacklinks === hasOverview) {
                    return false;
                }
                if (this.tableFilter === 'backlinks' && !hasBacklinks) {
                    return false;
                }
                if (this.tableFilter === 'overview' && !hasOverview) {
                    return false;
                }
                if (this.tableFilter === 'missing' && (hasBacklinks || hasOverview)) {
                    return false;
                }

                if (cat) {
                    const rowCat = (row.backlinks?.category || row.overview?.category || '').toLowerCase();
                    if (!rowCat.includes(cat)) {
                        return false;
                    }
                }

                return true;
            });
        },

        get sortedResults() {
            if (!this.sortBy) {
                return this.filteredResults;
            }

            const dir = this.sortDir === 'desc' ? -1 : 1;
            const getValue = (row) => {
                if (this.sortBy === 'domain') return (row.domain || '').toLowerCase();
                if (this.sortBy === 'category') return (row.backlinks?.category || row.overview?.category || '').toLowerCase();
                if (this.sortBy === 'overview') return (row.overview?.exists ? row.overview.file_name : '').toLowerCase();
                if (this.sortBy === 'backlinks') return (row.backlinks?.exists ? row.backlinks.file_name : '').toLowerCase();
                if (this.sortBy === 'date') {
                    const dates = [row.backlinks?.datetime, row.overview?.datetime].filter(Boolean).sort();
                    return dates.length ? dates[dates.length - 1] : '';
                }
                return '';
            };

            return [...this.filteredResults].sort((a, b) => {
                const va = getValue(a);
                const vb = getValue(b);
                if (!va && !vb) return 0;
                if (!va) return 1;
                if (!vb) return -1;
                return va.localeCompare(vb) * dir;
            });
        },

        toggleSort(column) {
            if (this.sortBy === column) {
                this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortBy = column;
                this.sortDir = 'asc';
            }
            this.sortOption = `${this.sortBy}:${this.sortDir}`;
            this.currentPage = 1;
        },

        applySortOption(value) {
            this.sortOption = value || '';
            if (!this.sortOption) {
                this.sortBy = '';
                this.sortDir = 'asc';
            } else {
                const [col, dir] = this.sortOption.split(':');
                this.sortBy = col || '';
                this.sortDir = dir === 'desc' ? 'desc' : 'asc';
            }
            this.currentPage = 1;
        },

        get totalPages() {
            if (this.sortedResults.length === 0) return 1;
            const size = Number(this.perPage);
            if (!size || size <= 0) return 1;
            return Math.ceil(this.sortedResults.length / size);
        },

        get pageStart() {
            const size = Number(this.perPage);
            if (!size || size <= 0) return 0;
            return (this.currentPage - 1) * size;
        },

        get pageEnd() {
            const size = Number(this.perPage);
            if (!size || size <= 0) return this.sortedResults.length;
            return Math.min(this.pageStart + size, this.sortedResults.length);
        },

        get paginatedResults() {
            const size = Number(this.perPage);
            if (!size || size <= 0) return this.sortedResults;
            return this.sortedResults.slice(this.pageStart, this.pageEnd);
        },

        setPerPage(value) {
            this.perPage = Number(value);
            this.currentPage = 1;
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.currentPage--;
            }
        },

        nextPage() {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
            }
        },

        categoryDotClass(category) {
            const normalized = String(category || '').trim().toLowerCase();
            if (normalized.includes('spam')) return 'bg-blue-500';
            if (normalized.includes('market')) return 'bg-emerald-500';
            if (normalized.includes('prepar')) return 'bg-amber-500';

            const palette = ['bg-violet-500', 'bg-rose-500', 'bg-cyan-500', 'bg-indigo-500', 'bg-teal-500'];
            let hash = 0;
            for (let i = 0; i < normalized.length; i++) {
                hash = (hash * 31 + normalized.charCodeAt(i)) >>> 0;
            }
            return palette[hash % palette.length];
        },

        async fetchGoogleStatus() {
            this.googleLoading = true;
            try {
                const data = await driveApi.getGoogleStatus();
                this.googleConnected = Boolean(data?.connected);
            } catch {
                this.googleConnected = false;
            } finally {
                this.googleLoading = false;
            }
        },

        async disconnectGoogle() {
            this.googleLoading = true;
            try {
                await driveApi.disconnectGoogle();
                this.googleConnected = false;
            } catch (err) {
                this.error = err.message || 'Failed to disconnect Google Drive.';
            } finally {
                this.googleLoading = false;
            }
        },

        async analyze() {
            if (this.loading || this.domainCount === 0) {
                return;
            }

            this.error = '';
            this.loading = true;

            try {
                const data = await driveApi.search({
                    domains: this.parsedDomains,
                    type: this.type,
                    status: this.status,
                    category: this.category.trim() || null,
                });

                this.results = data?.results || [];
                this.total = data?.total ?? this.results.length;
                this.tableFilter = 'all';
                this.currentPage = 1;
                this.hasSearched = true;
                this.fetchCategories();
            } catch (err) {
                this.error = err.message || 'Failed to analyze domains.';
            } finally {
                this.loading = false;
            }
        },

        async copyDomains() {
            const domains = this.sortedResults.map((row) => row.domain);
            if (domains.length === 0) {
                return;
            }

            const text = domains.join('\n');

            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const focusedElement = document.activeElement;
                    const clipboardField = document.createElement('textarea');
                    clipboardField.value = text;
                    clipboardField.readOnly = true;
                    clipboardField.style.position = 'fixed';
                    clipboardField.style.opacity = '0';
                    document.body.appendChild(clipboardField);

                    try {
                        clipboardField.select();
                        if (!document.execCommand('copy')) {
                            throw new Error('Clipboard copy failed.');
                        }
                    } finally {
                        clipboardField.remove();
                        focusedElement?.focus({ preventScroll: true });
                    }
                }

                const label = domains.length === 1 ? 'domain' : 'domains';
                this.$dispatch('toast', { message: `Copied ${domains.length} ${label}.` });
            } catch {
                this.$dispatch('toast', {
                    message: 'Could not copy domains. Check your browser’s clipboard permissions.',
                    type: 'error',
                });
            }
        },

        exportZip(option = 'all') {
            if (this.exporting || this.domainCount === 0) {
                return;
            }

            this.error = '';
            this.exporting = true;

            try {
                const optionMap = {
                    all: { type: 'all', status: 'all' },
                    both: { type: 'all', status: 'found' },
                    overview: { type: 'overview', status: 'all' },
                    backlinks: { type: 'backlinks', status: 'all' },
                };
                const { type, status } = optionMap[option] || optionMap.all;

                driveApi.streamZipDownload({
                    domains: this.parsedDomains,
                    type,
                    status,
                    category: this.category.trim() || null,
                });
            } catch (err) {
                this.error = err.message || 'Failed to start ZIP download.';
            } finally {
                window.setTimeout(() => {
                    this.exporting = false;
                }, 1500);
            }
        },

        clear() {
            this.domainsText = '';
            this.category = '';
            this.type = 'all';
            this.status = 'all';
            this.results = [];
            this.total = 0;
            this.hasSearched = false;
            this.error = '';
        },
    };
}

export default dashboardPage;
