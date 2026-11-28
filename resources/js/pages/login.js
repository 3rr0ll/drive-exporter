import authApi from '../api/authApi.js';

export function loginPage({ redirectTo = '/dashboard' } = {}) {
    return {
        accessKey: '',
        remember: true,
        loading: false,
        error: '',

        async submit() {
            if (this.loading) {
                return;
            }

            this.error = '';
            this.loading = true;

            try {
                await authApi.login(this.accessKey, this.remember);
                window.location.assign(redirectTo);
            } catch (err) {
                this.error = err.errors?.access_key?.[0] || err.message || 'Invalid access key. Please try again.';
            } finally {
                this.loading = false;
            }
        },
    };
}

export default loginPage;
