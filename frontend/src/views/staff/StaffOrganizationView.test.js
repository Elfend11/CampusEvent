import { createPinia, setActivePinia } from 'pinia'
import { flushPromises } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { mountRoute } from '@/__tests__/helpers'
import StaffOrganizationView from '@/views/staff/StaffOrganizationView.vue'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
  },
}))

vi.mock('@zxing/browser', () => ({
  BrowserQRCodeReader: class {
    decodeFromVideoDevice() {
      return Promise.resolve({ stop() {} })
    }
  },
}))

describe('StaffOrganizationView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('embeds the QR check-in panel directly inside the Staff organization workspace', async () => {
    api.get.mockImplementation((url) => {
      if (url === '/staff/dashboard') {
        return Promise.resolve({
          data: { data: { assigned_events_count: 1, check_ins_count: 3 } },
        })
      }
      if (url === '/staff/events') {
        return Promise.resolve({
          data: {
            data: [{
              id: 15,
              title: 'Konser Kampus',
              organization_name: 'BEM Kampus',
              location: 'Aula Utama',
              event_start: new Date(Date.now() - 3600000).toISOString(),
              event_end: new Date(Date.now() + 3600000).toISOString(),
              status: 'PUBLISHED',
            }],
          },
        })
      }
      if (url === '/check-in/events') {
        return Promise.resolve({
          data: {
            data: [{
              id: 15,
              title: 'Konser Kampus',
              organization_name: 'BEM Kampus',
              event_start: new Date(Date.now() - 3600000).toISOString(),
              event_end: new Date(Date.now() + 3600000).toISOString(),
            }],
          },
        })
      }
      if (url === '/check-in/history') {
        return Promise.resolve({ data: { data: [] } })
      }
      return Promise.reject(new Error(`Unexpected GET ${url}`))
    })

    const pinia = createPinia()
    setActivePinia(pinia)
    const auth = useAuthStore()
    auth.user = {
      id: 4,
      name: 'Staff',
      email: 'staff@campusevent.test',
      roles: ['STUDENT'],
      staff_events: [{ id: 15, title: 'Konser Kampus' }],
    }
    auth.initialized = true

    const { wrapper } = await mountRoute(
      StaffOrganizationView,
      '/staff/organizations',
      pinia,
    )
    await flushPromises()

    expect(wrapper.text()).toContain('Scan QR Peserta')
    await wrapper.findAll('button').find((button) => button.text().includes('Scan QR Peserta'))?.trigger('click')
    await flushPromises()

    expect(wrapper.find('.staff-scanner-panel').exists()).toBe(true)
    expect(wrapper.text()).toContain('Konser Kampus')
    expect(wrapper.find('.scanner-frame').exists()).toBe(true)

    wrapper.unmount()
  })

  it('keeps the scanner closed for ended events and invalid event dates', async () => {
    api.get.mockImplementation((url) => {
      if (url === '/staff/dashboard') {
        return Promise.resolve({
          data: { data: { assigned_events_count: 2, check_ins_count: 0 } },
        })
      }
      if (url === '/staff/events') {
        return Promise.resolve({
          data: {
            data: [
              {
                id: 21,
                title: 'Event Sudah Berakhir',
                organization_name: 'BEM Kampus',
                location: 'Aula Utama',
                event_start: new Date(Date.now() - 7200000).toISOString(),
                event_end: new Date(Date.now() - 3600000).toISOString(),
                status: 'PUBLISHED',
              },
              {
                id: 22,
                title: 'Event Tanggal Rusak',
                organization_name: 'BEM Kampus',
                location: 'Aula Utama',
                event_start: 'not-a-date',
                event_end: new Date(Date.now() + 3600000).toISOString(),
                status: 'PUBLISHED',
              },
            ],
          },
        })
      }
      return Promise.reject(new Error(`Unexpected GET ${url}`))
    })

    const pinia = createPinia()
    setActivePinia(pinia)
    const auth = useAuthStore()
    auth.user = {
      id: 4,
      name: 'Staff',
      email: 'staff@campusevent.test',
      roles: ['STUDENT'],
      staff_events: [{ id: 21, title: 'Event Sudah Berakhir' }],
    }
    auth.initialized = true

    const { wrapper } = await mountRoute(
      StaffOrganizationView,
      '/staff/organizations',
      pinia,
    )
    await flushPromises()

    const unavailableButtons = wrapper
      .findAll('button')
      .filter((button) => button.text().includes('Scanner belum tersedia'))

    expect(unavailableButtons).toHaveLength(2)
    unavailableButtons.forEach((button) => {
      expect(button.attributes('disabled')).toBeDefined()
    })

    await unavailableButtons[0].trigger('click')
    await flushPromises()
    expect(wrapper.find('.staff-scanner-panel').exists()).toBe(false)

    wrapper.unmount()
  })
})
