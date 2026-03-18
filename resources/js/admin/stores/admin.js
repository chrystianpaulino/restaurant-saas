import { defineStore } from 'pinia';
import api from '../../shared/api.js';

export const useAdminStore = defineStore('admin', {
    state: () => ({
        user: JSON.parse(localStorage.getItem('auth_user') ?? 'null'),
        token: localStorage.getItem('auth_token') ?? null,
    }),

    actions: {
        async login(email, password) {
            const { data } = await api.post('/auth/login', { email, password });
            this.token = data.token;
            this.user = data.user;
            localStorage.setItem('auth_token', data.token);
            localStorage.setItem('auth_user', JSON.stringify(data.user));
        },
        async logout() {
            try { await api.post('/auth/logout'); } catch {}
            this.token = null;
            this.user = null;
            localStorage.removeItem('auth_token');
            localStorage.removeItem('auth_user');
        },
    },

    getters: {
        isAuthenticated: (state) => !!state.token,
    },
});
