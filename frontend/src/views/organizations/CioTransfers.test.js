import { createPinia } from 'pinia'
import { flushPromises } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import { mountRoute } from '@/__tests__/helpers'
import AdminCioTransfersView from '@/views/organizations/AdminCioTransfersView.vue'
import CioTransfersView from '@/views/organizations/CioTransfersView.vue'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

describe('CIO transfer views', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('lets the addressed candidate accept a transfer and shows the audit history', async () => {
    const request = {
      id: 21,
      organization: { id: 4, name: 'Himpunan Teknologi' },
      old_cio: { id: 8, name: 'CIO Lama' },
      candidate: { id: 12, name: 'Calon CIO' },
      mode: 'STANDARD',
      status: 'PENDING_CANDIDATE',
      candidate_status: 'PENDING',
      history: [{
        action: 'REQUESTED',
        actor: { id: 8, name: 'CIO Lama' },
        occurred_at: '2026-12-12T10:00:00+00:00',
        reason: 'Peralihan tugas.',
      }],
    }

    api.get.mockImplementation((path) => {
      if (path === '/auth/user') {
        return Promise.resolve({
          data: { data: { id: 12, name: 'Calon CIO', roles: ['STUDENT'], cio_organizations: [] } },
        })
      }

      return Promise.resolve({ data: { data: [request] } })
    })
    api.post.mockResolvedValue({ data: { data: { ...request, status: 'PENDING_ADMIN' } } })

    const { wrapper } = await mountRoute(
      CioTransfersView,
      '/cio-transfers',
      createPinia(),
    )

    expect(wrapper.text()).toContain('Himpunan Teknologi')
    expect(wrapper.text()).toContain('Peralihan tugas.')
    await wrapper.get('button').trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/cio-transfers/21/accept', {})
    expect(wrapper.text()).toContain('Penerimaan tersimpan')
  })

  it('shows Admin recovery verification and decision controls without participant data', async () => {
    const transfer = {
      id: 31,
      organization: { id: 5, name: 'Komunitas Sains', status: 'ACTIVE' },
      old_cio: { id: 7, name: 'CIO Lama' },
      candidate: { id: 9, name: 'CIO Baru' },
      mode: 'RECOVERY',
      status: 'PENDING_ADMIN',
      candidate_status: 'ACCEPTED',
      recovery_reason: 'CIO lama tidak dapat dihubungi.',
      verification_notes: 'Upaya kontak tercatat pada tanggal yang disetujui.',
      history: [],
    }

    api.get.mockImplementation((path) => Promise.resolve({
      data: {
        data: path.endsWith('recovery-organizations')
          ? [{ id: 5, name: 'Komunitas Sains', current_cio: 'CIO Lama' }]
          : [transfer],
      },
    }))

    const { wrapper } = await mountRoute(
      AdminCioTransfersView,
      '/admin/cio-transfers',
      createPinia(),
    )

    expect(wrapper.text()).toContain('Upaya kontak tercatat')
    expect(wrapper.text()).toContain('Setujui transfer')
    expect(wrapper.text()).not.toContain('peserta@example.test')
  })
})
