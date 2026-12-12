import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import DashboardRouteView from '@/views/DashboardRouteView.vue'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
  },
}))

vi.mock('@/views/DashboardView.vue', () => ({
  default: {
    name: 'DashboardViewStub',
    template: '<div class="dashboard-view-stub">Dashboard pengguna</div>',
  },
}))

vi.mock('@/views/staff/StaffOrganizationView.vue', () => ({
  default: {
    name: 'StaffOrganizationViewStub',
    template: '<div class="staff-view-stub">Dashboard penugasan</div>',
  },
}))

async function mountView(user) {
  const pinia = createPinia()
  setActivePinia(pinia)
  const auth = useAuthStore()
  auth.user = user
  auth.initialized = true

  const wrapper = mount(DashboardRouteView, {
    global: {
      plugins: [pinia],
    },
  })

  await flushPromises()

  return { wrapper, auth }
}

describe('DashboardRouteView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it.each([
    ['Admin', { id: 1, roles: ['SUPER_ADMIN'], cio_organizations: [], staff_events: [] }],
    ['ordinary user', { id: 2, roles: ['STUDENT'], cio_organizations: [], staff_events: [] }],
    [
      'CIO who is also Staff',
      {
        id: 3,
        roles: ['STUDENT'],
        cio_organizations: [{ id: 12, name: 'Himpunan' }],
        staff_events: [{ id: 15, title: 'Seminar' }],
      },
    ],
  ])('renders the normal dashboard for %s without loading Staff events', async (_label, user) => {
    const { wrapper } = await mountView(user)

    expect(wrapper.find('.dashboard-view-stub').exists()).toBe(true)
    expect(wrapper.find('.staff-view-stub').exists()).toBe(false)
    expect(api.get).not.toHaveBeenCalled()
  })

  it('renders the Staff assignment dashboard for an active Staff context', async () => {
    api.get.mockResolvedValueOnce({
      data: { data: [{ id: 15, title: 'Seminar', status: 'PUBLISHED' }] },
    })

    const { wrapper, auth } = await mountView({
      id: 4,
      roles: ['STUDENT'],
      cio_organizations: [],
      staff_events: [{ id: 15, title: 'Seminar' }],
    })

    expect(api.get).toHaveBeenCalledWith('/staff/events')
    expect(wrapper.find('.staff-view-stub').exists()).toBe(true)
    expect(wrapper.find('.dashboard-view-stub').exists()).toBe(false)
    expect(auth.user.staff_events).toHaveLength(1)
  })

  it('returns to the normal dashboard when the Staff assignment is no longer active', async () => {
    api.get.mockResolvedValueOnce({ data: { data: [] } })

    const { wrapper, auth } = await mountView({
      id: 4,
      roles: ['STUDENT'],
      cio_organizations: [],
      staff_events: [{ id: 15, title: 'Seminar' }],
    })

    expect(wrapper.find('.dashboard-view-stub').exists()).toBe(true)
    expect(wrapper.find('.staff-view-stub').exists()).toBe(false)
    expect(auth.isStaff).toBe(false)
  })

  it('shows an error instead of the wrong dashboard when Staff context loading fails', async () => {
    api.get.mockRejectedValueOnce({
      response: {
        status: 500,
        data: { message: 'Konteks Staff sedang tidak tersedia.' },
      },
    })

    const { wrapper } = await mountView({
      id: 4,
      roles: ['STUDENT'],
      cio_organizations: [],
      staff_events: [{ id: 15, title: 'Seminar' }],
    })

    expect(wrapper.text()).toContain('Konteks Staff belum dapat dimuat')
    expect(wrapper.text()).toContain('Konteks Staff sedang tidak tersedia.')
    expect(wrapper.find('.dashboard-view-stub').exists()).toBe(false)
    expect(wrapper.find('.staff-view-stub').exists()).toBe(false)
  })

  it('retries Staff context loading after a failure', async () => {
    api.get
      .mockRejectedValueOnce({ response: { status: 500, data: {} } })
      .mockResolvedValueOnce({
        data: { data: [{ id: 15, title: 'Seminar', status: 'PUBLISHED' }] },
      })

    const { wrapper } = await mountView({
      id: 4,
      roles: ['STUDENT'],
      cio_organizations: [],
      staff_events: [{ id: 15, title: 'Seminar' }],
    })

    const retry = wrapper.findAll('button').find((button) => button.text() === 'Coba lagi')
    await retry.trigger('click')
    await flushPromises()

    expect(api.get).toHaveBeenCalledTimes(2)
    expect(wrapper.find('.staff-view-stub').exists()).toBe(true)
    expect(wrapper.text()).not.toContain('Konteks Staff belum dapat dimuat')
  })
})
