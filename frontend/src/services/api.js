import axios from 'axios'

const api = axios.create({
  baseURL: '/api/v1',
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

let unauthorizedHandler = null

/**
 * Register the application-level reaction to an expired authenticated session.
 * A handler is optional so isolated API consumers (for example tests) can use
 * the client without redirecting anywhere.
 */
export function setUnauthorizedHandler(handler) {
  unauthorizedHandler = typeof handler === 'function' ? handler : null
}

/**
 * Central 401 decision point. Only a real 401 clears the session; 403, 419,
 * 422, and 500 stay normal request errors handled by the calling view.
 */
export function handleResponseError(error) {
  if (
    error?.response?.status === 401 &&
    !error.config?.skipAuthRedirect &&
    unauthorizedHandler
  ) {
    unauthorizedHandler(error)
  }

  return Promise.reject(error)
}

api.interceptors.response.use((response) => response, handleResponseError)

export default api
