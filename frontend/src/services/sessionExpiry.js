/**
 * Build the application reaction to a 401 from an authenticated request.
 *
 * - A guest request that gets 401 (for example the initial session probe) is
 *   left alone; there is no session to expire.
 * - A real session expiry clears auth state once and redirects protected pages
 *   to login while keeping the intended destination.
 * - Login itself never redirects again, so repeated 401 responses cannot loop.
 */
export function createSessionExpiryHandler({ auth, router }) {
  let redirecting = false

  return async () => {
    const expired = auth.handleSessionExpired()

    if (!expired) {
      return
    }

    const current = router.currentRoute.value
    const requiresAuth = Boolean(current.meta?.requiresAuth)

    if (!requiresAuth || current.name === 'login' || redirecting) {
      return
    }

    redirecting = true

    try {
      await router.replace({
        name: 'login',
        query: {
          redirect: current.fullPath,
          expired: '1',
        },
      })
    } catch {
      // Navigation may already be in progress; the guard still protects the
      // destination and the next navigation retries with the cleared session.
    } finally {
      redirecting = false
    }
  }
}
