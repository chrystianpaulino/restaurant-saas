import { defineStore } from 'pinia';
import axios from 'axios';

const api = axios.create({
    baseURL: '/api/v1',
    headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
    },
});

api.interceptors.request.use((config) => {
    const token = localStorage.getItem('master_auth_token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            localStorage.removeItem('master_auth_token');
            localStorage.removeItem('master_auth_user');
            window.location.href = '/master/login';
        }
        return Promise.reject(error);
    },
);

export { api };

export const useMasterAuthStore = defineStore('masterAuth', {
    state: () => ({
        user: JSON.parse(localStorage.getItem('master_auth_user') ?? 'null'),
        token: localStorage.getItem('master_auth_token') ?? null,
    }),

    actions: {
        async login(email, password) {
            const { data } = await api.post('/auth/master-login', { email, password });
            this.token = data.token;
            this.user = data.user;
            localStorage.setItem('master_auth_token', data.token);
            localStorage.setItem('master_auth_user', JSON.stringify(data.user));
        },
        async logout() {
            try {
                await api.post('/auth/logout');
            } catch {
                // ignore
            }
            this.token = null;
            this.user = null;
            localStorage.removeItem('master_auth_token');
            localStorage.removeItem('master_auth_user');
        },
    },

    getters: {
        isAuthenticated: (state) => !!state.token,
    },
});
