import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Attach JWT token to every request (including Inertia page visits)
// so HandleInertiaRequests can resolve the authenticated user via JWTAuth::parseToken()
const token = localStorage.getItem('token');
if (token) {
    window.axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
}

