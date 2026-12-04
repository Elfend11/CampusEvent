import { createPinia, setActivePinia } from 'pinia'
import { flushPromises } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import { mountRoute } from '@/__tests__/helpers'
import PaymentView from '@/views/payments/PaymentView.vue'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

const past = (hours) => new Date(Date.now() - hours * 3_600_000).toISOString()
const future = (hours) => new Date(Date.now() + hours * 3_600_000).toISOString()

function payment(overrides = {}, registrationOverrides = {}) {
  return {
    id: 5,
    amount: 25000,
    status: 'PENDING',
    paid_at: null,
    registration: {
      id: 9,
      status: 'PENDING',
      expires_at: future(0.1),
      event: {
        id: 1,
        title: 'Workshop UI Kampus',
        category: 'Workshop',
        location: 'Lab 3',
        event_start: future(24),
        organization: { name: 'BEM Kampus' },
      },
      ticket: null,
      ...registrationOverrides,
    },
    ...overrides,
  }
}

function mockPayment(payload) {
  api.get.mockResolvedValueOnce({ data: { data: payload } })
}

function piniaForPayment() {
  const pinia = createPinia()
  setActivePinia(pinia)

  return pinia
}

describe('PaymentView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('simulates a successful payment and reveals the ticket token', async () => {
    mockPayment(payment())
    const { wrapper } = await mountRoute(PaymentView, '/payments/5', piniaForPayment())

    expect(wrapper.text()).toContain('Belum Dibayar')
    expect(wrapper.text()).toContain('Rp')
    const successButton = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Simulasikan pembayaran berhasil'))

    expect(successButton.attributes('disabled')).toBeUndefined()

    api.post.mockResolvedValueOnce({
      data: {
        data: payment(
          { status: 'PAID', paid_at: new Date().toISOString() },
          {
            status: 'CONFIRMED',
            expires_at: null,
            ticket: { id: 21, status: 'ACTIVE', ticket_code: 'TCK-9' },
          },
        ),
        ticket_token: 'tok-paid',
      },
    })

    await successButton.trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/payments/5/simulate', { success: true })
    expect(wrapper.text()).toContain('Pembayaran berhasil')
    expect(wrapper.text()).toContain('tok-paid')
    expect(wrapper.text()).toContain('TCK-9')
    expect(wrapper.text()).not.toContain('Simulasikan pembayaran berhasil')

    wrapper.unmount()
  })

  it('disables payment actions when the reservation has expired', async () => {
    mockPayment(payment({}, { expires_at: past(1) }))
    const { wrapper } = await mountRoute(PaymentView, '/payments/5', piniaForPayment())

    const successButton = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Simulasikan pembayaran berhasil'))
    const failureButton = wrapper
      .findAll('button')
      .find((button) => button.text().includes('Simulasikan pembayaran gagal'))

    expect(successButton.attributes('disabled')).toBeDefined()
    expect(failureButton.attributes('disabled')).toBeDefined()
    expect(wrapper.text()).toContain('Reservasi kedaluwarsa')

    wrapper.unmount()
  })

  it('shows an inactive state after a cancelled reservation', async () => {
    mockPayment(
      payment(
        {},
        {
          status: 'CANCELLED',
          expires_at: past(1),
        },
      ),
    )
    const { wrapper } = await mountRoute(PaymentView, '/payments/5', piniaForPayment())

    expect(wrapper.text()).toContain('Dibatalkan')
    expect(wrapper.text()).toContain('tidak dapat dibayar lagi')
    expect(wrapper.text()).not.toContain('Simulasikan pembayaran berhasil')

    wrapper.unmount()
  })
})
