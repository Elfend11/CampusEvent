import { createPinia, setActivePinia } from 'pinia'
import { flushPromises } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { mountRoute } from '@/__tests__/helpers'
import EventDetailView from '@/views/events/EventDetailView.vue'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

const future = (hours) => new Date(Date.now() + hours * 3_600_000).toISOString()
const past = (hours) => new Date(Date.now() - hours * 3_600_000).toISOString()

function event(overrides = {}) {
  return {
    id: 1,
    title: 'Workshop UI Kampus',
    description: 'Belajar merancang antarmuka.',
    status: 'PUBLISHED',
    category: 'Workshop',
    location: 'Lab 3',
    event_start: future(24),
    event_end: future(27),
    registration_start: past(24),
    registration_end: future(12),
    capacity: 10,
    available_quota: 3,
    ticket_price: 0,
    is_free: true,
    organization: { name: 'BEM Kampus' },
    ...overrides,
  }
}

function mockEvent(eventPayload, registrations = []) {
  api.get.mockImplementation((url) => {
    if (url === '/events/1') {
      return Promise.resolve({ data: { data: eventPayload } })
    }

    if (url === '/registrations') {
      return Promise.resolve({ data: { data: registrations } })
    }

    return Promise.reject(new Error(`Unexpected GET ${url}`))
  })
}

function withUser(roles) {
  const pinia = createPinia()
  setActivePinia(pinia)
  const auth = useAuthStore()
  auth.user = { id: 7, name: 'Pengguna', roles }
  auth.initialized = true

  return pinia
}

describe('EventDetailView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('shows current quota and registers a student for a free event', async () => {
    mockEvent(event())
    const pinia = withUser(['STUDENT'])
    const { wrapper } = await mountRoute(EventDetailView, '/events/1', pinia)

    expect(wrapper.text()).toContain('3 dari 10 tersisa')
    expect(wrapper.find('[role="progressbar"]').attributes('aria-valuenow')).toBe('70')

    api.post.mockResolvedValueOnce({
      data: {
        data: {
          id: 11,
          status: 'CONFIRMED',
          ticket: { id: 21, status: 'ACTIVE', ticket_code: 'TCK-11' },
          ticket_token: 'tok-123',
        },
      },
    })

    const registerButton = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Daftar sekarang'))

    expect(registerButton).toBeTruthy()
    await registerButton.trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/registrations', { event_id: 1 })
    expect(wrapper.text()).toContain('Pendaftaran berhasil')
    expect(wrapper.text()).toContain('tok-123')
    expect(wrapper.text()).toContain('Tiket Anda sudah aktif')

    wrapper.unmount()
  })

  it('explains that registration is closed when quota is exhausted', async () => {
    mockEvent(event({ available_quota: 0 }))
    const pinia = withUser(['STUDENT'])
    const { wrapper } = await mountRoute(EventDetailView, '/events/1', pinia)

    expect(wrapper.text()).toContain('Kuota tiket sudah habis.')
    expect(wrapper.text()).not.toContain('Daftar sekarang')

    wrapper.unmount()
  })

  it('shows the backend sold-out rejection with a way back to events', async () => {
    mockEvent(event())
    const pinia = withUser(['STUDENT'])
    const { wrapper } = await mountRoute(EventDetailView, '/events/1', pinia)

    api.get.mockImplementation((url) => {
      if (url === '/events/1') {
        return Promise.resolve({ data: { data: event({ available_quota: 0 }) } })
      }

      if (url === '/registrations') {
        return Promise.resolve({ data: { data: [] } })
      }

      return Promise.reject(new Error(`Unexpected GET ${url}`))
    })

    api.post.mockRejectedValueOnce({
      response: {
        status: 409,
        data: { message: 'Kuota tiket sudah habis.' },
      },
    })

    const registerButton = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Daftar sekarang'))

    await registerButton.trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('Tiket sudah habis')
    expect(wrapper.text()).toContain('Kuota tiket sudah habis.')
    expect(wrapper.text()).toContain('Pendaftaran tidak berhasil')
    expect(wrapper.text()).toContain('Kembali ke halaman event')
    expect(wrapper.text()).not.toContain('Daftar sekarang')
    expect(wrapper.text()).toContain('0 dari 10 tersisa')
    expect(
      wrapper.findAll('a').find((link) => link.text().includes('Kembali ke halaman event')).attributes('href'),
    ).toBe('/stub-events')
    expect(api.get.mock.calls.filter(([url]) => url === '/events/1')).toHaveLength(2)
    expect(api.get.mock.calls.filter(([url]) => url === '/registrations')).toHaveLength(2)

    wrapper.unmount()
  })

  it.each([
    [401, 'Sesi Anda berakhir'],
    [403, 'Akun Anda tidak memiliki izin'],
    [404, 'Event tidak ditemukan'],
  ])('shows a clear registration message for HTTP %i', async (status, message) => {
    mockEvent(event())
    const pinia = withUser(['STUDENT'])
    const { wrapper } = await mountRoute(EventDetailView, '/events/1', pinia)

    api.post.mockRejectedValueOnce({ response: { status, data: {} } })

    const registerButton = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Daftar sekarang'))

    await registerButton.trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain(message)
    wrapper.unmount()
  })

  it('does not repeat the registration request while one is in flight', async () => {
    mockEvent(event())
    const pinia = withUser(['STUDENT'])
    const { wrapper } = await mountRoute(EventDetailView, '/events/1', pinia)

    let resolveRequest
    api.post.mockImplementationOnce(
      () =>
        new Promise((resolve) => {
          resolveRequest = resolve
        }),
    )

    const registerButton = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Daftar sekarang'))

    await registerButton.trigger('click')

    const processingButton = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Memproses'))

    expect(processingButton).toBeTruthy()
    expect(processingButton.attributes('disabled')).toBeDefined()

    await registerButton.trigger('click')
    expect(api.post).toHaveBeenCalledTimes(1)

    resolveRequest({
      data: {
        data: {
          id: 11,
          status: 'CONFIRMED',
          ticket: { id: 21, status: 'ACTIVE', ticket_code: 'TCK-11' },
          ticket_token: 'tok-123',
        },
      },
    })
    await flushPromises()

    wrapper.unmount()
  })

  it('shows a friendly message instead of raw server errors', async () => {
    mockEvent(event())
    const pinia = withUser(['STUDENT'])
    const { wrapper } = await mountRoute(EventDetailView, '/events/1', pinia)

    api.post.mockRejectedValueOnce({
      response: {
        status: 500,
        data: { message: 'SQLSTATE[HY000] technical internals' },
      },
    })

    const registerButton = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Daftar sekarang'))

    await registerButton.trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('Pendaftaran tidak berhasil. Silakan coba lagi.')
    expect(wrapper.text()).not.toContain('SQLSTATE')

    wrapper.unmount()
  })

  it('preserves validation messages for other client errors', async () => {
    mockEvent(event())
    const pinia = withUser(['STUDENT'])
    const { wrapper } = await mountRoute(EventDetailView, '/events/1', pinia)

    api.post.mockRejectedValueOnce({
      response: {
        status: 422,
        data: { errors: { event_id: ['Pendaftaran untuk event ini sudah ditutup.'] } },
      },
    })

    const registerButton = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Daftar sekarang'))

    await registerButton.trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('Pendaftaran untuk event ini sudah ditutup.')

    wrapper.unmount()
  })

  it('surfaces a registration status load failure instead of pretending none exists', async () => {
    api.get.mockImplementation((url) => {
      if (url === '/events/1') {
        return Promise.resolve({ data: { data: event() } })
      }

      if (url === '/registrations') {
        return Promise.reject({
          response: {
            status: 500,
            data: { message: 'Status pendaftaran tidak dapat dibaca.' },
          },
        })
      }

      return Promise.reject(new Error(`Unexpected GET ${url}`))
    })
    const pinia = withUser(['STUDENT'])
    const { wrapper } = await mountRoute(EventDetailView, '/events/1', pinia)

    expect(wrapper.text()).toContain('Status pendaftaran tidak termuat')
    expect(wrapper.text()).toContain('Status pendaftaran tidak dapat dibaca.')

    wrapper.unmount()
  })

  it('does not offer registration to non-student accounts', async () => {
    mockEvent(event())
    const pinia = withUser(['ORGANIZATION_ADMIN'])
    const { wrapper } = await mountRoute(EventDetailView, '/events/1', pinia)

    expect(wrapper.text()).toContain('role mahasiswa (STUDENT)')
    expect(wrapper.text()).not.toContain('Daftar sekarang')

    wrapper.unmount()
  })

  it('shows an active reservation countdown and payment link', async () => {
    mockEvent(event({ ticket_price: 25000, is_free: false }), [
      {
        id: 12,
        status: 'PENDING',
        expires_at: future(0.1),
        payment: { id: 31 },
        ticket: null,
      },
    ])
    const pinia = withUser(['STUDENT'])
    const { wrapper } = await mountRoute(EventDetailView, '/events/1', pinia)

    expect(wrapper.text()).toContain('Reservasi aktif')
    expect(wrapper.text()).toContain('Bayar sekarang')

    wrapper.unmount()
  })
})
