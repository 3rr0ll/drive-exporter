import driveApi from '../api/driveApi.js';
import envApi from '../api/envApi.js';

export function settingsPage({ googleAuthUrl = '/google/auth', initialTab = 'env' } = {}) {
    return {
        activeTab: initialTab === 'google' ? 'google' : 'env',
        googleAuthUrl,

        googleConnected: false,
        googleAccount: null,
        googleLoading: true,
        googleError: '',
        showDisconnectModal: false,
        disconnectingGoogle: false,

        variables: [],
        envLoading: true,
        envError: '',
        revealedValues: {},

        showForm: false,
        saving: false,
        deleteTarget: null,
        deleting: false,
        form: {
            id: null,
            key: '',
            value: '',
            type: 'secret',
            note: '',
        },

        async init() {
            await Promise.all([
                this.loadVariables(),
                this.fetchGoogleStatus(),
            ]);
        },

        async fetchGoogleStatus() {
            this.googleLoading = true;
            this.googleError = '';
            try {
                const data = await driveApi.getGoogleStatus();
                this.googleConnected = Boolean(data?.connected);
                this.googleAccount = data?.account || null;
            } catch {
                this.googleConnected = false;
                this.googleAccount = null;
            } finally {
                this.googleLoading = false;
            }
        },

        promptDisconnectGoogle() {
            this.googleError = '';
            this.showDisconnectModal = true;
        },

        cancelDisconnectGoogle() {
            if (this.disconnectingGoogle) return;
            this.showDisconnectModal = false;
        },

        async confirmDisconnectGoogle() {
            if (this.disconnectingGoogle) return;
            this.disconnectingGoogle = true;
            this.googleError = '';
            try {
                await driveApi.disconnectGoogle();
                this.googleConnected = false;
                this.googleAccount = null;
                this.showDisconnectModal = false;
                window.dispatchEvent(new CustomEvent('toast', {
                    detail: { message: 'Google Drive disconnected.', type: 'success' },
                }));
            } catch (err) {
                this.googleError = err.message || 'Failed to disconnect Google Drive.';
            } finally {
                this.disconnectingGoogle = false;
            }
        },

        async loadVariables() {
            this.envLoading = true;
            this.envError = '';
            try {
                const data = await envApi.list();
                this.variables = Array.isArray(data) ? data : (data?.data || []);
            } catch (err) {
                this.envError = err.message || 'Failed to load environment variables.';
            } finally {
                this.envLoading = false;
            }
        },

        openCreate() {
            this.envError = '';
            this.form = { id: null, key: '', value: '', type: 'secret', note: '' };
            this.showForm = true;
        },

        openEdit(variable) {
            this.envError = '';
            this.form = {
                id: variable.id,
                key: variable.key,
                value: '',
                type: variable.type || 'secret',
                note: variable.note || '',
            };
            this.showForm = true;
        },

        cancelForm() {
            this.showForm = false;
            this.envError = '';
        },

        async saveVariable() {
            if (this.saving) return;
            this.saving = true;
            this.envError = '';

            try {
                const payload = {
                    key: this.form.key.trim().toUpperCase(),
                    type: this.form.type,
                    note: this.form.note.trim() || null,
                };

                if (this.form.value !== '') {
                    payload.value = this.form.value;
                }

                if (this.form.id) {
                    await envApi.update(this.form.id, payload);
                } else {
                    payload.value = this.form.value;
                    await envApi.create(payload);
                }

                this.showForm = false;
                await this.loadVariables();
            } catch (err) {
                const firstFieldError = err.errors ? Object.values(err.errors).flat()[0] : null;
                this.envError = firstFieldError || err.message || 'Failed to save variable.';
            } finally {
                this.saving = false;
            }
        },

        promptDeleteVariable(variable) {
            this.envError = '';
            this.deleteTarget = variable;
        },

        cancelDeleteVariable() {
            if (this.deleting) return;
            this.deleteTarget = null;
        },

        async confirmDeleteVariable() {
            if (!this.deleteTarget || this.deleting) return;
            this.deleting = true;
            this.envError = '';

            try {
                const id = this.deleteTarget.id;
                await envApi.remove(id);
                delete this.revealedValues[id];
                this.deleteTarget = null;
                await this.loadVariables();
            } catch (err) {
                this.envError = err.message || 'Failed to delete variable.';
            } finally {
                this.deleting = false;
            }
        },

        async toggleReveal(variable) {
            if (this.revealedValues[variable.id] !== undefined) {
                delete this.revealedValues[variable.id];
                return;
            }

            try {
                const data = await envApi.reveal(variable.id);
                this.revealedValues[variable.id] = data?.value ?? '';
            } catch (err) {
                this.envError = err.message || 'Failed to reveal value.';
            }
        },
    };
}

export default settingsPage;
