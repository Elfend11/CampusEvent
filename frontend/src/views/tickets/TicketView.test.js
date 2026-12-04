import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import { mountRoute } from '@/__tests__/helpers'
import TicketView from '@/views/tickets/TicketView.vue'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

vi.mock('qrcode', () => ({
  default: {
    toDataURL: vi.fn().mockResolvedValue('data:image/png;base64,QR'),
  },
}))

function ticket(overrides = {}) {
  return {
    id: 7,
    ticket_code: 'TCK-7',
    status: 'ACTIVE',
    token: 'plain-token',
    owner: { name: 'Siti Aminah' },
    attendance: null,
    event: {
      id: 1,
      title: 'Konser Kampus',
      category: 'Konser',
      location: 'Lapangan Utama',
      event_start: '2027-02-01T10:00:00+08:00',
      event_end: '2027-02-01T13:00:00+08:00',
      organization: { name: 'BEM Kampus' },
    },
    ...overrides,
  }
}

function piniaInstance() {
  const pinia = createPinia()
  setActivePinia(pinia)

  return pinia
}

describe('TicketView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('renders an active ticket with owner, event, code, and QR image', async () => {
    api.get.mockResolvedValueOnce({ data: { data: ticket() } })
    const { wrapper } = await mountRoute(TicketView, '/tickets/7', piniaInstance())

    expect(wrapper.text()).toContain('TCK-7')
    expect(wrapper.text()).toContain('Konser Kampus')
    expect(wrapper.text()).toContain('Siti Aminah')
    expect(wrapper.text()).toContain('Aktif')
    expect(wrapper.text()).toContain('Tunjukkan QR saat masuk')
    expect(wrapper.find('img').attributes('src')).toBe('data:image/png;base64,QR')

    wrapper.unmount()
  })

  it('marks a used ticket and shows the recorded check-in time', async () => {
    api.get.mockResolvedValueOnce({
      data: {
        data: ticket({
          status: 'USED',
          attendance: { checked_in_at: '2027-02-01T10:15:00+08:00' },
        }),
      },
    })
    const { wrapper } = await mountRoute(TicketView, '/tickets/7', piniaInstance())

    expect(wrapper.text()).toContain('Sudah digunakan')
    expect(wrapper.text()).toContain('Check-in tercatat')

    wrapper.unmount()
  })

  it('shows a void ticket as unusable', async () => {
    api.get.mockResolvedValueOnce({ data: { data: ticket({ status: 'VOID' }) } })
    const { wrapper } = await mountRoute(TicketView, '/tickets/7', piniaInstance())

    expect(wrapper.text()).toContain('Dibatalkan')
    expect(wrapper.text()).toContain('Tiket tidak aktif')

    wrapper.unmount()
  })

  it('surfaces a ticket loading error', async () => {
    api.get.mockRejectedValueOnce({
      response: { status: 404, data: { message: 'Tiket tidak ditemukan.' } },
    })
    const { wrapper } = await mountRoute(TicketView, '/tickets/7', piniaInstance())

    expect(wrapper.text()).toContain('Tiket belum bisa dimuat')
    expect(wrapper.text()).toContain('Tiket tidak ditemukan.')

    wrapper.unmount()
  })
})
