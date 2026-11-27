import axios from 'axios'

// All API calls go to /api/v1 on the same address as the page (Vite forwards them to Laravel).
export const http = axios.create({
  baseURL: '/api/v1',
  withCredentials: true,
  headers: { Accept: 'application/json' },
})

// Laravel needs this cookie before the first login request (CSRF protection).
export function ensureCsrf() {
  return axios.get('/sanctum/csrf-cookie', { withCredentials: true, headers: { Accept: 'application/json' } })
}

// If the session expires, tell the app so it can show the login page.
http.interceptors.response.use(
  (response) => response,
  (error) => {
    const url = error.config?.url ?? ''
    if (error.response?.status === 401 && !url.includes('/auth/')) {
      window.dispatchEvent(new Event('nutriml:unauthorized'))
    }
    return Promise.reject(error)
  },
)

// Turns an API error into a readable sentence (including the real cause of server errors).
export function errorMessage(error, fallback = 'Something went wrong. Please try again.') {
  const status = error?.response?.status
  const data = error?.response?.data
  if (data?.errors) return Object.values(data.errors).flat().join(' ')
  if (typeof data?.message === 'string' && data.message) {
    return status >= 500 ? `Server error (${status}): ${data.message}` : data.message
  }
  if (status >= 500) return `Server error (${status}). The details are in backend/storage/logs/laravel.log.`
  if (status === 419) return 'Your session expired. Refresh the page and try again.'
  if (error?.code === 'ECONNABORTED') return 'This is taking too long. Check that the Laravel server (php artisan serve) is running, then try again.'
  if (error?.code === 'ERR_NETWORK') return 'Cannot reach the server. Is it running?'
  return fallback
}
