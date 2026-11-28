import api from '../services/api-client.js';

export const envApi = {
    list() {
        return api.get('/environment-variables');
    },

    create(payload) {
        return api.post('/environment-variables', payload);
    },

    update(id, payload) {
        return api.put(`/environment-variables/${id}`, payload);
    },

    remove(id) {
        return api.delete(`/environment-variables/${id}`);
    },

    reveal(id) {
        return api.post(`/environment-variables/${id}/reveal`);
    },
};

export default envApi;
