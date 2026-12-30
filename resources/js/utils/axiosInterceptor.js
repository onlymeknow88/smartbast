/**
 * Axios Interceptor for JWT Token Management
 * Automatically handles token expiration and refresh
 */

import TokenManager from './tokenManager';
import axios from 'axios';

// Flag untuk mencegah infinite loop pada refresh token
let isRefreshing = false;
let failedQueue = [];

const processQueue = (error, token = null) => {
    failedQueue.forEach(prom => {
        if (error) {
            prom.reject(error);
        } else {
            prom.resolve(token);
        }
    });

    failedQueue = [];
};

// Request interceptor - menambahkan token ke header
axios.interceptors.request.use(
    (config) => {
        const token = localStorage.getItem('token');
        if (token) {
            config.headers.Authorization = `Bearer ${token}`;
        }
        return config;
    },
    (error) => {
        return Promise.reject(error);
    }
);

// Response interceptor - handle token expiration
axios.interceptors.response.use(
    (response) => {
        return response;
    },
    async (error) => {
        const originalRequest = error.config;

        // Jika error 401 dan bukan request refresh token
        if (error.response?.status === 401 && !originalRequest._retry) {
            if (isRefreshing) {
                // Jika sedang refresh, masukkan ke queue
                return new Promise(function(resolve, reject) {
                    failedQueue.push({ resolve, reject });
                }).then(token => {
                    originalRequest.headers.Authorization = 'Bearer ' + token;
                    return axios(originalRequest);
                }).catch(err => {
                    return Promise.reject(err);
                });
            }

            originalRequest._retry = true;
            isRefreshing = true;

            try {
                // Coba refresh token
                const newToken = await TokenManager.refreshToken();

                if (newToken) {
                    // Update queue dengan token baru
                    processQueue(null, newToken);

                    // Retry original request
                    originalRequest.headers.Authorization = 'Bearer ' + newToken;
                    return axios(originalRequest);
                } else {
                    throw new Error('Token refresh failed');
                }
            } catch (refreshError) {
                // Refresh gagal, logout user
                processQueue(refreshError, null);
                TokenManager.handleTokenExpired();
                return Promise.reject(refreshError);
            } finally {
                isRefreshing = false;
            }
        }

        return Promise.reject(error);
    }
);

export default axios;
