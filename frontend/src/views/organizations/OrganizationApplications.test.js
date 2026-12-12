import { createPinia } from 'pinia'
import { flushPromises } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import { mountRoute } from '@/__tests__/helpers'
import AdminOrganizationApplicationsView from '@/views/organizations/AdminOrganizationApplicationsView.vue'
import OrganizationApplicationView from '@/views/organizations/OrganizationApplicationView.vue'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

describe('organization application views', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('shows the applicant status and rejection reason', async () => {
    api.get.mockResolvedValue({
      data: {
        data: [{
          id: 8,
          name: 'Komunitas Sains',
          type: 'COMMUNITY',
          status: 'REJECTED',
          category: 'Sains',
          created_at: '2026-12-12T10:00:00+00:00',
          decision_reason: 'Mohon lengkapi informasi perwakilan.',
        }],
      },
    })

    const { wrapper } = await mountRoute(
      OrganizationApplicationView,
      '/organization-applications',
      createPinia(),
    )

    expect(wrapper.text()).toContain('Ditolak')
    expect(wrapper.text()).toContain('Mohon lengkapi informasi perwakilan.')
    expect(wrapper.text()).toContain('Pengajuan saya')
  })

  it('requires an institution for Formal applications but not Community applications', async () => {
    api.get.mockResolvedValue({ data: { data: [] } })

    const { wrapper } = await mountRoute(
      OrganizationApplicationView,
      '/organization-applications',
      createPinia(),
    )
    const typeSelect = wrapper.get('select')
    const institution = wrapper.findAll('label').find((label) => label.text().includes('Asal institusi')).get('input')

    expect(institution.attributes('required')).toBeUndefined()
    await typeSelect.setValue('FORMAL')
    expect(institution.attributes('required')).toBeDefined()
  })

  it('shows community duplicate warning to admins and submits a recorded decision reason', async () => {
    const detail = {
      id: 42,
      name: 'Komunitas Sains',
      type: 'COMMUNITY',
      status: 'PENDING',
      description: 'Kegiatan sains kampus.',
      category: 'Sains',
      representative_name: 'Perwakilan',
      representative_position: 'Koordinator',
      representative_email: 'contact@example.test',
      representative_phone: null,
      institution: null,
      social_link: null,
      possible_community_duplicate: true,
    }
    api.get.mockImplementation((path) => Promise.resolve({
      data: {
        data: path.endsWith('/42') ? detail : [{ id: 42, name: detail.name, type: detail.type, category: detail.category }],
      },
    }))
    api.post.mockResolvedValue({
      data: { data: { ...detail, status: 'APPROVED', decision_reason: 'Kewenangan telah diverifikasi.' } },
    })

    const { wrapper } = await mountRoute(
      AdminOrganizationApplicationsView,
      '/admin/organization-applications',
      createPinia(),
    )

    await wrapper.get('.queue-item').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Kandidat duplikat Community')
    expect(wrapper.text()).toContain('contact@example.test')

    await wrapper.get('#decision-reason').setValue('Kewenangan telah diverifikasi.')
    await wrapper.get('.decision-actions button').trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith(
      '/admin/organization-applications/42/approve',
      { reason: 'Kewenangan telah diverifikasi.' },
    )
    expect(wrapper.text()).toContain('Keputusan tersimpan')
  })
})
