import { describe, expect, it, vi } from 'vitest'

import { createSessionExpiryHandler } from '@/services/sessionExpiry'

function setup({ expired = true, route = {}, replace } = {}) {
  const auth = {
    handleSessionExpired: vi.fn().mockReturnValue(expired),
  }
  const router = {
    currentRoute: {
      value: {
        name: 'reports',
        fullPath: '/reports/events/1?page=2',
        meta: { requiresAuth: true },
        ...route,
      },
    },
    replace: replace ?? vi.fn().mockResolvedValue(),
  }

  return {
    auth,
    router,
    handler: createSessionExpiryHandler({ auth, router }),
  }
}

describe('session expiry handler', () => {
  it('clears auth and preserves the intended protected destination', async () => {
    const { auth, router, handler } = setup()

    await handler()

    expect(auth.handleSessionExpired).toHaveBeenCalledOnce()
    expect(router.replace).toHaveBeenCalledWith({
      name: 'login',
      query: {
        redirect: '/reports/events/1?page=2',
        expired: '1',
      },
    })
  })

  it('does not redirect guest requests that have no session to expire', async () => {
    const { router, handler } = setup({ expired: false })

    await handler()

    expect(router.replace).not.toHaveBeenCalled()
  })

  it('leaves public pages and login alone after a 401', async () => {
    const publicPage = setup({
      route: { name: 'events', meta: { requiresAuth: false } },
    })
    await publicPage.handler()
    expect(publicPage.router.replace).not.toHaveBeenCalled()

    const loginPage = setup({
      route: { name: 'login', meta: { requiresAuth: false } },
    })
    await loginPage.handler()
    expect(loginPage.router.replace).not.toHaveBeenCalled()
  })

  it('does not start a second redirect while one is in flight', async () => {
    let resolveReplace
    const replace = vi.fn(() => new Promise((resolve) => {
      resolveReplace = resolve
    }))
    const { router, handler } = setup({ replace })

    const first = handler()
    await handler()
    expect(replace).toHaveBeenCalledTimes(1)

    resolveReplace()
    await first
  })

  it('swallows navigation failures instead of creating an unhandled rejection', async () => {
    const { handler } = setup({
      replace: vi.fn().mockRejectedValue(new Error('navigation aborted')),
    })

    await expect(handler()).resolves.toBeUndefined()
  })
})
