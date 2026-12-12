import { createPinia, setActivePinia } from 'pinia'
import { flushPromises } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { mountRoute } from '@/__tests__/helpers'
import StaffInvitationsView from '@/views/staff/StaffInvitationsView.vue'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

const start = '2026-12-20T10:00:00+08:00'
const end = '2026-12-20T14:00:00+08:00'

function invitation(id, status, overrides = {}) {
  return {
    id,
    invitation_number: 1,
    status,
    expires_at: '2026-12-19T10:00:00+08:00',
    responded_at: status === 'PENDING' ? null : '2026-12-13T10:00:00+08:00',
    response_reason: null,
    invited_by: { id: 12, name: 'CIO Organisasi' },
    event: {
      id: 15,
      title: 'Seminar Kampus',
      organization_name: 'BEM Kampus',
      event_start: start,
      event_end: end,
    },
    ...overrides,
  }
}

function mockApi(invitations, events = []) {
  api.get.mockImplementation((url) => {
    if (url === '/staff-invitations/mine') {
      return Promise.resolve({ data: { data: invitations } })
    }
    if (url === '/staff/events') {
      return Promise.resolve({ data: { data: events } })
    }
    if (url === '/auth/user') {
      return Promise.resolve({
        data: {
          data: {
            id: 4,
            name: 'Staff Demo',
            email: 'staff@campusevent.test',
            roles: ['STUDENT'],
            cio_organizations: [],
            staff_events: events,
          },
        },
      })
    }

    return Promise.reject(new Error(`Unexpected GET ${url}`))
  })
}

async function mountView() {
  const pinia = createPinia()
  setActivePinia(pinia)
  const auth = useAuthStore()
  auth.initialized = true

  const { wrapper } = await mountRoute(
    StaffInvitationsView,
    '/staff/invitations',
    pinia,
  )
  await flushPromises()

  return { wrapper, auth }
}

describe('StaffInvitationsView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('renders every invitation status with the correct Indonesian label', async () => {
    mockApi([
      invitation(1, 'PENDING'),
      invitation(2, 'ACCEPTED'),
      invitation(3, 'REJECTED'),
      invitation(4, 'REVOKED'),
      invitation(5, 'EXPIRED'),
    ])

    const { wrapper } = await mountView()
    const text = wrapper.text()

    expect(text).toContain('Menunggu jawaban')
    expect(text).toContain('Diterima')
    expect(text).toContain('Ditolak')
    expect(text).toContain('Dicabut')
    expect(text).toContain('Kedaluwarsa')
    expect(wrapper.findAll('.invitation-list li')).toHaveLength(5)

    wrapper.unmount()
  })

  it('accepts a pending invitation and reloads the invitations and assignments', async () => {
    const pending = invitation(1, 'PENDING')
    mockApi([pending])
    api.post.mockResolvedValue({ data: { data: pending } })

    const { wrapper } = await mountView()
    const accept = wrapper
      .findAll('button')
      .find((button) => button.text() === 'Terima')

    await accept.trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/staff-invitations/1/accept', {})
    expect(wrapper.text()).toContain('Undangan untuk “Seminar Kampus” diterima.')
    expect(api.get).toHaveBeenCalledWith('/staff-invitations/mine')

    wrapper.unmount()
  })

  it('rejects an invitation with the optional reason', async () => {
    const pending = invitation(1, 'PENDING')
    mockApi([pending])
    api.post.mockResolvedValue({ data: { data: pending } })

    const { wrapper } = await mountView()
    await wrapper.get('.reason-input').setValue('Jadwal bertabrakan.')

    const reject = wrapper
      .findAll('button')
      .find((button) => button.text() === 'Tolak')

    await reject.trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/staff-invitations/1/reject', {
      reason: 'Jadwal bertabrakan.',
    })
    expect(wrapper.text()).toContain('Undangan untuk “Seminar Kampus” ditolak.')

    wrapper.unmount()
  })

  it('only lists events returned by the accepted Staff assignment endpoint', async () => {
    mockApi(
      [invitation(1, 'ACCEPTED')],
      [{
        id: 15,
        title: 'Seminar Kampus',
        organization_name: 'BEM Kampus',
        location: 'Aula',
        event_start: start,
        event_end: end,
        status: 'PUBLISHED',
      }],
    )

    const { wrapper } = await mountView()

    expect(wrapper.get('.event-list').text()).toContain('Seminar Kampus')
    expect(wrapper.text()).toContain('Akses hanya tersedia selama penugasan Staff tetap aktif.')

    wrapper.unmount()
  })

  it('shows an error when invitations cannot be loaded', async () => {
    api.get.mockRejectedValue({
      response: { status: 500, data: { message: 'Undangan tidak tersedia.' } },
    })

    const { wrapper } = await mountView()

    expect(wrapper.text()).toContain('Undangan tidak tersedia.')
    expect(wrapper.text()).toContain('Data belum bisa dimuat')

    wrapper.unmount()
  })
})
