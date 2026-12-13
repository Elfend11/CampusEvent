import { afterEach, describe, expect, it, vi } from 'vitest'

import { handleResponseError, setUnauthorizedHandler } from '@/services/api'

describe('API 401 handling', () => {
  afterEach(() => {
    setUnauthorizedHandler(null)
  })

  it('calls the session handler only for a real 401', async () => {
    const handler = vi.fn()
    setUnauthorizedHandler(handler)

    const unauthorized = { response: { status: 401 }, config: {} }
    await expect(handleResponseError(unauthorized)).rejects.toBe(unauthorized)

    for (const status of [403, 419, 422, 500]) {
      const error = { response: { status }, config: {} }
      await expect(handleResponseError(error)).rejects.toBe(error)
    }

    expect(handler).toHaveBeenCalledTimes(1)
    expect(handler).toHaveBeenCalledWith(unauthorized)
  })

  it('allows a request to opt out of the global redirect', async () => {
    const handler = vi.fn()
    setUnauthorizedHandler(handler)

    const error = {
      response: { status: 401 },
      config: { skipAuthRedirect: true },
    }

    await expect(handleResponseError(error)).rejects.toBe(error)
    expect(handler).not.toHaveBeenCalled()
  })

  it('safely rejects when no handler is installed', async () => {
    const error = { response: { status: 401 }, config: {} }

    await expect(handleResponseError(error)).rejects.toBe(error)
  })
})
