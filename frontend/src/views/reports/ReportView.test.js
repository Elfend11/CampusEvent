import { createPinia, setActivePinia } from 'pinia'
import { flushPromises } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { mountRoute } from '@/__tests__/helpers'
import ReportView from '@/views/reports/ReportView.vue'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

function registration(overrides = {}) {
  return {
    id: 41,
    status: 'CONFIRMED',
    created_at: '2026-12-13T09:00:00+08:00',
    user: { id: 9, name: 'Peserta Demo', email: 'peserta@example.test' },
    payment: { status: 'PAID' },
    ticket: { ticket_code: 'CE-0041' },
    ...overrides,
  }
}

function reportPayload(overrides = {}) {
  return {
    event: {
      id: 1,
      title: 'Workshop UI Kampus',
      event_start: '2026-12-20T09:00:00+08:00',
      organization: { name: 'BEM Kampus' },
    },
    summary: {
      capacity: 10,
      available_quota: 8,
      reserved_count: 0,
      sold_count: 2,
      registrations_count: 1,
      confirmed_registrations_count: 1,
      pending_registrations_count: 0,
      tickets_count: 1,
      used_tickets_count: 0,
      check_ins_count: 0,
      paid_payments_total: 0,
    },
    registrations: [registration()],
    meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 },
    ...overrides,
  }
}

function withUser(user) {
  const pinia = createPinia()
  setActivePinia(pinia)
  const auth = useAuthStore()
  auth.user = user
  auth.initialized = true

  return pinia
}

const cio = {
  id: 2,
  name: 'CIO',
  roles: [],
  cio_organizations: [{ id: 1 }],
  staff_events: [],
}

const staff = {
  id: 3,
  name: 'Staff',
  roles: [],
  cio_organizations: [],
  staff_events: [{ id: 1 }],
}

function backLink(wrapper) {
  return wrapper.findAll('a').find((link) => link.text().includes('Kembali ke event'))
}

function buttonWithText(wrapper, text) {
  return wrapper.findAll('button').find((button) => button.text().includes(text))
}

describe('ReportView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    api.get.mockResolvedValue({ data: { data: reportPayload() } })
    api.post.mockResolvedValue({ data: { data: registration({ status: 'CANCELLED' }) } })
  })

  it('sends a CIO back to event management', async () => {
    const pinia = withUser(cio)
    const { wrapper } = await mountRoute(ReportView, '/reports/events/1', pinia)

    expect(backLink(wrapper).attributes('href')).toBe('/stub-manage-events')
    expect(wrapper.find('#report-search').attributes('placeholder')).toBe(
      'Nama, email, atau kode tiket',
    )

    wrapper.unmount()
  })

  it('sends Staff back to their workspace instead of the CIO-only route', async () => {
    const pinia = withUser(staff)
    const { wrapper } = await mountRoute(ReportView, '/reports/events/1', pinia)

    expect(backLink(wrapper).attributes('href')).toBe('/stub-staff-organizations')
    expect(wrapper.find('#report-search').attributes('placeholder')).toBe(
      'Nama atau kode tiket',
    )

    wrapper.unmount()
  })

  it('cancels a registration with a reason and reports the outcome', async () => {
    const pinia = withUser(cio)
    const { wrapper } = await mountRoute(ReportView, '/reports/events/1', pinia)

    await buttonWithText(wrapper, 'Batalkan').trigger('click')
    expect(wrapper.find('#cancel-panel-title').text()).toContain('Peserta Demo')

    await wrapper.find('#cancel-reason').setValue('Peserta mengajukan pembatalan resmi.')
    await wrapper.find('.cancel-panel').trigger('submit')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/registrations/41/cancel', {
      reason: 'Peserta mengajukan pembatalan resmi.',
    })
    expect(wrapper.text()).toContain('Pembatalan tersimpan')
    expect(wrapper.text()).toContain('tiket lama menjadi VOID')
    expect(wrapper.find('#cancel-reason').exists()).toBe(false)

    wrapper.unmount()
  })

  it('requires a meaningful reason before calling the cancellation API', async () => {
    const pinia = withUser(cio)
    const { wrapper } = await mountRoute(ReportView, '/reports/events/1', pinia)

    await buttonWithText(wrapper, 'Batalkan').trigger('click')
    await wrapper.find('#cancel-reason').setValue('pendek')
    await wrapper.find('.cancel-panel').trigger('submit')
    await flushPromises()

    expect(api.post).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Alasan pembatalan minimal 10 karakter.')

    wrapper.unmount()
  })

  it('shows a validation error returned by the cancellation endpoint', async () => {
    api.post.mockRejectedValueOnce({
      response: {
        status: 422,
        data: { errors: { reason: ['Alasan ditolak oleh server.'] } },
      },
    })
    const pinia = withUser(cio)
    const { wrapper } = await mountRoute(ReportView, '/reports/events/1', pinia)

    await buttonWithText(wrapper, 'Batalkan').trigger('click')
    await wrapper.find('#cancel-reason').setValue('Alasan yang cukup panjang.')
    await wrapper.find('.cancel-panel').trigger('submit')
    await flushPromises()

    expect(wrapper.text()).toContain('Alasan ditolak oleh server.')
    expect(wrapper.find('#cancel-reason').exists()).toBe(true)

    wrapper.unmount()
  })

  it('does not expose cancellation controls to Staff', async () => {
    const pinia = withUser(staff)
    const { wrapper } = await mountRoute(ReportView, '/reports/events/1', pinia)

    expect(buttonWithText(wrapper, 'Batalkan')).toBeUndefined()
    expect(wrapper.text()).not.toContain('Tindakan')

    wrapper.unmount()
  })

  it('does not offer cancellation for terminal registrations', async () => {
    api.get.mockResolvedValue({
      data: {
        data: reportPayload({
          registrations: [registration({ status: 'CANCELLED' })],
        }),
      },
    })
    const pinia = withUser(cio)
    const { wrapper } = await mountRoute(ReportView, '/reports/events/1', pinia)

    expect(buttonWithText(wrapper, 'Batalkan')).toBeUndefined()

    wrapper.unmount()
  })
})
