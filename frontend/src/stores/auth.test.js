import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

vi.mock('axios', () => ({
  default: {
    get: vi.fn().mockResolvedValue({}),
  },
}))

describe('auth store', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('loads the authenticated user once', async () => {
    api.get.mockResolvedValueOnce({
      data: { data: { id: 1, name: 'Mahasiswa', roles: ['STUDENT'] } },
    })

    const auth = useAuthStore()

    await auth.fetchUser()

    expect(api.get).toHaveBeenCalledWith('/auth/user')
    expect(auth.isAuthenticated).toBe(true)
    expect(auth.initialized).toBe(true)
    expect(auth.hasRole('STUDENT')).toBe(true)
    expect(auth.hasAnyRole(['SUPER_ADMIN', 'STUDENT'])).toBe(true)
    expect(auth.hasRole('SUPER_ADMIN')).toBe(false)
  })

  it('treats an expired session as unauthenticated without throwing', async () => {
    api.get.mockRejectedValueOnce({ response: { status: 401 } })

    const auth = useAuthStore()

    await auth.fetchUser()

    expect(auth.user).toBeNull()
    expect(auth.isAuthenticated).toBe(false)
    expect(auth.initialized).toBe(true)
  })

  it('logs in through Sanctum and stores the returned user', async () => {
    api.post.mockResolvedValueOnce({
      data: { data: { id: 2, name: 'Admin', roles: ['SUPER_ADMIN'] } },
    })

    const auth = useAuthStore()
    const user = await auth.login({ email: 'admin@example.test', password: 'secret' })

    expect(user.roles).toEqual(['SUPER_ADMIN'])
    expect(auth.user).toEqual({ id: 2, name: 'Admin', roles: ['SUPER_ADMIN'] })
    expect(auth.initialized).toBe(true)
    expect(api.post).toHaveBeenCalledWith('/auth/login', {
      email: 'admin@example.test',
      password: 'secret',
    })
  })

  it('clears the local session even when the logout request fails', async () => {
    api.post.mockRejectedValueOnce(new Error('offline'))

    const auth = useAuthStore()
    auth.user = { id: 2, roles: ['SUPER_ADMIN'] }

    await expect(auth.logout()).rejects.toThrow('offline')

    expect(auth.user).toBeNull()
  })
})
