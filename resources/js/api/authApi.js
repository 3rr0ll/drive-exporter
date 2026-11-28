import api from '../services/api-client.js';

export const authApi = {
    login(accessKey, remember = false) {
        return api.post('/login', { access_key: accessKey, remember });
    },

    logout() {
        return api.post('/logout');
    },
};

export default authApi;
