import { createPinia, setActivePinia } from 'pinia'
import { flushPromises } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { mountRoute } from '@/__tests__/helpers'
import CheckInView from '@/views/checkin/CheckInView.vue'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

vi.mock('@zxing/browser', () => ({
  BrowserQRCodeReader: class {
    decodeFromVideoDevice() {
      return Promise.resolve({ stop() {} })
    }
  },
}))

const future = (hours) => new Date(Date.now() + hours * 3_600_000).toISOString()

function activeEvent() {
  return {
    id: 3,
    title: 'Konser Kampus',
    organization_name: 'BEM Kampus',
    event_start: new Date(Date.now() - 3_600_000).toISOString(),
    event_end: future(2),
  }
}

function mockLoad(history = []) {
  api.get.mockImplementation((url) => {
    if (url === '/check-in/events') {
      return Promise.resolve({ data: { data: [activeEvent()] } })
    }

    if (url === '/check-in/history') {
      return Promise.resolve({ data: { data: history } })
    }


    return Promise.reject(new Error(`Unexpected GET ${url}`))
  })
}

function officerPinia() {
  const pinia = createPinia()
  setActivePinia(pinia)
  const auth = useAuthStore()
  auth.user = { id: 4, name: 'Staff', roles: ['STUDENT'], staff_events: [{ id: 15 }] }
  auth.initialized = true

  return pinia
}

describe('CheckInView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('renders the visible QR scanner area and preselects the Staff event', async () => {
    mockLoad()
    const { wrapper } = await mountRoute(
      CheckInView,
      '/check-in?event_id=3',
      officerPinia(),
    )

    expect(wrapper.find('.scanner-shell').exists()).toBe(true)
    expect(wrapper.find('.scanner-frame').exists()).toBe(true)
    expect(wrapper.text()).toContain('Arahkan QR tiket ke bingkai pemindaian')
    expect(wrapper.find('#checkin-event').element.value).toBe('3')

    wrapper.unmount()
  })

  it('requires a token before calling the check-in API', async () => {
    mockLoad()
    const { wrapper } = await mountRoute(CheckInView, '/check-in', officerPinia())

    expect(wrapper.find('#checkin-event').element.value).toBe('3')

    await wrapper.find('form.scan-card').trigger('submit')
    await flushPromises()

    expect(wrapper.text()).toContain('Masukkan token QR tiket.')
    expect(api.post).not.toHaveBeenCalled()

    wrapper.unmount()
  })

  it('shows the backend reason and status for an already used ticket', async () => {
    mockLoad()
    const { wrapper } = await mountRoute(CheckInView, '/check-in', officerPinia())

    await wrapper.find('#ticket-token').setValue('used-token')

    api.post.mockRejectedValueOnce({
      response: {
        status: 409,
        data: {
          message: 'Tiket sudah digunakan untuk check-in.',
          data: {
            status: 'USED',
            owner: { name: 'Siti Aminah' },
            event: { title: 'Konser Kampus' },
            ticket_code: 'TCK-7',
          },
        },
      },
    })

    await wrapper.find('form.scan-card').trigger('submit')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/check-in/validate', {
      token: 'used-token',
      event_id: 3,
    })
    expect(wrapper.text()).toContain('Tiket tidak dapat digunakan')
    expect(wrapper.text()).toContain('Tiket sudah digunakan untuk check-in.')
    expect(wrapper.text()).toContain('Sudah digunakan')
    expect(wrapper.text()).toContain('Siti Aminah')

    wrapper.unmount()
  })

  it('records a successful check-in and refreshes history', async () => {
    mockLoad()
    const { wrapper } = await mountRoute(CheckInView, '/check-in', officerPinia())

    await wrapper.find('#ticket-token').setValue('valid-token')

    api.post.mockResolvedValueOnce({
      data: {
        valid: true,
        data: {
          status: 'USED',
          owner: { name: 'Siti Aminah' },
          event: { title: 'Konser Kampus' },
          ticket_code: 'TCK-7',
          attendance: { checked_in_at: new Date().toISOString() },
        },
      },
    })

    await wrapper.find('form.scan-card').trigger('submit')
    await flushPromises()

    expect(wrapper.text()).toContain('Check-in berhasil')
    expect(wrapper.text()).toContain('Siti Aminah')
    expect(wrapper.text()).toContain('TCK-7')

    wrapper.unmount()
  })

  it('shows the empty state when no event is currently open', async () => {
    api.get.mockImplementation((url) => {
      if (url === '/check-in/events') {
        return Promise.resolve({ data: { data: [] } })
      }

      return Promise.resolve({ data: { data: [] } })
    })

    const { wrapper } = await mountRoute(CheckInView, '/check-in', officerPinia())

    expect(wrapper.text()).toContain('Scanner belum tersedia')

    wrapper.unmount()
  })
})
