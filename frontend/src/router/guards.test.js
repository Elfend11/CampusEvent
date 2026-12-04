import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import router from '@/router'
import { useAuthStore } from '@/stores/auth'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

function signIn(roles) {
  const pinia = createPinia()
  setActivePinia(pinia)
  const auth = useAuthStore()
  auth.user = { id: 1, name: 'Pengguna', roles }
  auth.initialized = true

  return auth
}

describe('router access guards', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    window.scrollTo = vi.fn()
  })

  it('redirects guests to login and preserves the redirect target', async () => {
    signIn(null)
    useAuthStore().user = null

    await router.push('/registrations')

    expect(router.currentRoute.value.name).toBe('login')
    expect(router.currentRoute.value.query.redirect).toBe('/registrations')
  })

  it('keeps students out of manager-only pages', async () => {
    signIn(['STUDENT'])

    await router.push('/manage/events')

    expect(router.currentRoute.value.name).toBe('dashboard')
  })

  it('allows managers into manager-only pages', async () => {
    signIn(['SUPER_ADMIN'])

    await router.push('/manage/events')

    expect(router.currentRoute.value.name).toBe('manage-events')
  })

  it('sends officer-only accounts to their own dashboard', async () => {
    signIn(['CHECK_IN_OFFICER'])

    await router.push('/dashboard')

    expect(router.currentRoute.value.name).toBe('officer-dashboard')
  })

  it('blocks check-in when the officer has no active assignment', async () => {
    signIn(['CHECK_IN_OFFICER'])
    api.get.mockRejectedValueOnce({ response: { status: 403 } })

    await router.push('/check-in')

    expect(router.currentRoute.value.name).toBe('officer-dashboard')
    expect(api.get).toHaveBeenCalledWith('/check-in/events')
  })
})
