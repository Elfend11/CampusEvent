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

function signIn(roles, cioOrganizations = [], staffEvents = []) {
  const pinia = createPinia()
  setActivePinia(pinia)
  const auth = useAuthStore()
  auth.user = {
    id: 1,
    name: 'Pengguna',
    roles,
    cio_organizations: cioOrganizations,
    staff_events: staffEvents,
  }
  auth.initialized = true

  return auth
}

describe('router access guards', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    api.get.mockReset()
    window.scrollTo = vi.fn()
    api.get.mockResolvedValue({ data: { data: [] } })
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

  it('allows CIO context into organization event management', async () => {
    signIn(['STUDENT'], [{ id: 12, name: 'Himpunan' }])

    await router.push('/manage/events')

    expect(router.currentRoute.value.name).toBe('manage-events')
  })

  it('keeps platform admins out of internal event management', async () => {
    signIn(['SUPER_ADMIN'])
    await router.push('/dashboard')

    await router.push('/manage/events')

    expect(router.currentRoute.value.name).toBe('dashboard')

    await router.push('/organizations')

    expect(router.currentRoute.value.name).toBe('organizations')
  })

  it('allows a transfer candidate to open their transfer inbox', async () => {
    signIn(['STUDENT'])

    await router.push('/cio-transfers')

    expect(router.currentRoute.value.name).toBe('cio-transfers')
  })

  it('restricts transfer review to platform admins', async () => {
    signIn(['STUDENT'])

    await router.push('/admin/cio-transfers')

    expect(router.currentRoute.value.name).toBe('dashboard')

    signIn(['SUPER_ADMIN'])

    await router.push('/admin/cio-transfers')

    expect(router.currentRoute.value.name).toBe('admin-cio-transfers')
  })

  it('allows students to open their organization application page', async () => {
    signIn(['STUDENT'])

    await router.push('/organization-applications')

    expect(router.currentRoute.value.name).toBe('organization-applications')
  })

  it('restricts organization application review to platform admins', async () => {
    signIn(['STUDENT'])

    await router.push('/admin/organization-applications')

    expect(router.currentRoute.value.name).toBe('dashboard')

    signIn(['SUPER_ADMIN'])

    await router.push('/admin/organization-applications')

    expect(router.currentRoute.value.name).toBe('organizations')
  })


  it('redirects Staff dashboard to the Staff organization page', async () => {
    signIn(['STUDENT'], [], [{ id: 15, title: 'Seminar' }])
    api.get.mockImplementation((url) => Promise.resolve(
      url === '/staff/events'
        ? { data: { data: [{ id: 15, title: 'Seminar' }] } }
        : { data: { data: [] } },
    ))

    await router.push('/dashboard')

    expect(router.currentRoute.value.name).toBe('staff-organizations')

    await router.push('/cio-transfers')
    expect(router.currentRoute.value.name).toBe('staff-organizations')
  })

  it('allows Staff with an accepted assignment into check-in', async () => {
    signIn(['STUDENT'], [], [{ id: 15, title: 'Seminar' }])
    api.get.mockResolvedValueOnce({ data: { data: [{ id: 15 }] } })

    await router.push('/check-in')

    expect(router.currentRoute.value.name).toBe('check-in')
    expect(api.get).toHaveBeenCalledWith('/staff/events')
  })

  it('loads Staff context from accepted assignments before the first protected route', async () => {
    signIn(['STUDENT'])
    api.get.mockResolvedValueOnce({ data: { data: [{ id: 15, title: 'Seminar' }] } })

    await router.push('/dashboard')
    await router.push('/check-in')

    expect(router.currentRoute.value.name).toBe('check-in')
    expect(api.get).toHaveBeenCalledWith('/staff/events')
    expect(useAuthStore().isStaff).toBe(true)
  })

  it('allows active Staff to open event reports but blocks unassigned users', async () => {
    signIn(['STUDENT'], [], [{ id: 15, title: 'Seminar' }])
    api.get.mockImplementation((url) => Promise.resolve(
      url === '/staff/events'
        ? { data: { data: [{ id: 15 }] } }
        : { data: { data: [] } },
    ))

    await router.push('/reports/events/15')

    expect(router.currentRoute.value.name).toBe('event-report')

    signIn(['STUDENT'])
    api.get.mockResolvedValue({ data: { data: [] } })
    await router.push('/dashboard')

    await router.push('/reports/events/15')

    expect(router.currentRoute.value.name).toBe('dashboard')
  })

  it('redirects legacy officer and admin-petugas URLs away', async () => {
    signIn(['STUDENT'])

    await router.push('/officer')
    expect(router.currentRoute.value.name).toBe('dashboard')

    await router.push('/admin/check-in-officers')
    expect(router.currentRoute.value.name).toBe('dashboard')

    await router.push('/register/officer')
    expect(router.currentRoute.value.name).toBe('dashboard')
  })

  it('keeps public routes available without login and without Staff requests', async () => {
    signIn(null)
    useAuthStore().user = null

    await router.push('/events')
    expect(router.currentRoute.value.name).toBe('events')

    await router.push('/')
    expect(router.currentRoute.value.name).toBe('home')
    expect(api.get).not.toHaveBeenCalled()
  })

  it('does not request /staff/events for an ordinary user', async () => {
    signIn(['STUDENT'])

    await router.push('/dashboard')
    expect(router.currentRoute.value.name).toBe('dashboard')

    await router.push('/events')
    expect(router.currentRoute.value.name).toBe('events')
    expect(api.get).not.toHaveBeenCalled()
  })

  it('keeps ordinary users out of operational Staff pages', async () => {
    signIn(['STUDENT'])

    await router.push('/staff/organizations')
    expect(router.currentRoute.value.name).toBe('dashboard')
    expect(api.get).toHaveBeenCalledWith('/staff/events')

    await router.push('/check-in')
    expect(router.currentRoute.value.name).toBe('dashboard')
    expect(api.get).toHaveBeenCalledTimes(2)
  })

  it('allows the invitation inbox for an authenticated candidate but not guests', async () => {
    signIn(['STUDENT'])

    await router.push('/staff/invitations')
    expect(router.currentRoute.value.name).toBe('staff-invitations')

    signIn(null)
    useAuthStore().user = null
    await router.push('/events')
    await router.push('/staff/invitations')

    expect(router.currentRoute.value.name).toBe('login')
    expect(router.currentRoute.value.query.redirect).toBe('/staff/invitations')
  })

  it('fails closed when a stale Staff context no longer has active assignments', async () => {
    signIn(['STUDENT'], [], [{ id: 15, title: 'Seminar' }])
    api.get.mockResolvedValueOnce({ data: { data: [] } })

    await router.push('/staff/organizations')

    expect(router.currentRoute.value.name).toBe('dashboard')
    expect(api.get).toHaveBeenCalledWith('/staff/events')
    expect(useAuthStore().isStaff).toBe(false)
  })

  it('fails closed when the Staff assignment check errors', async () => {
    signIn(['STUDENT'], [], [{ id: 15, title: 'Seminar' }])
    api.get.mockRejectedValueOnce({ response: { status: 500 } })

    await router.push('/check-in')

    expect(router.currentRoute.value.name).toBe('dashboard')
  })

  it('blocks Staff report access for an event outside the accepted assignments', async () => {
    signIn(['STUDENT'], [], [{ id: 15, title: 'Seminar' }])
    api.get.mockResolvedValueOnce({ data: { data: [{ id: 15 }] } })

    await router.push('/reports/events/99')

    expect(router.currentRoute.value.name).toBe('dashboard')
  })

  it('keeps the CIO dashboard and transfer inbox for a CIO who is also Staff', async () => {
    signIn(['STUDENT'], [{ id: 12, name: 'Himpunan' }], [{ id: 15, title: 'Seminar' }])

    await router.push('/dashboard')
    expect(router.currentRoute.value.name).toBe('dashboard')

    await router.push('/cio-transfers')
    expect(router.currentRoute.value.name).toBe('cio-transfers')
    expect(api.get).not.toHaveBeenCalled()
  })

  it('keeps platform admins out of Staff pages even if a stale assignment exists', async () => {
    signIn(['SUPER_ADMIN'], [], [{ id: 15, title: 'Seminar' }])

    await router.push('/staff/organizations')

    expect(router.currentRoute.value.name).toBe('dashboard')
    expect(api.get).not.toHaveBeenCalled()
  })
})
