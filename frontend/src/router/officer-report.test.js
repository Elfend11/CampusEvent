import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import router from '@/router'
import { useAuthStore } from '@/stores/auth'

function signIn(roles) {
  const pinia = createPinia()
  setActivePinia(pinia)
  const auth = useAuthStore()
  auth.user = { id: 1, name: 'Petugas', roles }
  auth.initialized = true
}

describe('officer event report route', () => {
  beforeEach(async () => {
    window.scrollTo = vi.fn()
    const pinia = createPinia()
    setActivePinia(pinia)
    const auth = useAuthStore()
    auth.initialized = true
    await router.push('/')
  })

  it('allows CIO accounts into the officer-layout report route', async () => {
    signIn(['CHECK_IN_OFFICER'])

    await router.push('/officer/reports/events/42')

    expect(router.currentRoute.value.name).toBe('officer-event-report')
    expect(router.currentRoute.value.meta.layout).toBe('officer')
  })

  it('keeps students out of the officer report route', async () => {
    signIn(['STUDENT'])

    await router.push('/officer/reports/events/42')

    expect(router.currentRoute.value.name).toBe('dashboard')
  })
})
