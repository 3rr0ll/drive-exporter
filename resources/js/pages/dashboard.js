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

        loading: false,
        exporting: false,
        error: '',
        hasSearched: false,
        total: 0,
        results: [],

        currentPage: 1,
        perPage: 50,

        async init() {
            await this.fetchGoogleStatus();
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

        get totalPages() {
            if (this.results.length === 0) return 1;
            const size = Number(this.perPage);
            if (!size || size <= 0) return 1;
            return Math.ceil(this.results.length / size);
        },

        get pageStart() {
            const size = Number(this.perPage);
            if (!size || size <= 0) return 0;
            return (this.currentPage - 1) * size;
        },

        get pageEnd() {
            const size = Number(this.perPage);
            if (!size || size <= 0) return this.results.length;
            return Math.min(this.pageStart + size, this.results.length);
        },

        get paginatedResults() {
            const size = Number(this.perPage);
            if (!size || size <= 0) return this.results;
            return this.results.slice(this.pageStart, this.pageEnd);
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
                this.currentPage = 1;
                this.hasSearched = true;
            } catch (err) {
                this.error = err.message || 'Failed to analyze domains.';
            } finally {
                this.loading = false;
            }
        },

        exportZip() {
            if (this.exporting || this.domainCount === 0) {
                return;
            }

            this.error = '';
            this.exporting = true;

            try {
                driveApi.streamZipDownload({
                    domains: this.parsedDomains,
                    type: this.type,
                    status: this.status,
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
