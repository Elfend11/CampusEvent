import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import ProfileView from '@/views/ProfileView.vue'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

async function mountProfile() {
  const pinia = createPinia()
  setActivePinia(pinia)
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/profile', name: 'profile', component: ProfileView },
      { path: '/login', name: 'login', component: { template: '<div />' } },
    ],
  })

  await router.push('/profile')
  await router.isReady()

  const wrapper = mount(ProfileView, {
    global: {
      plugins: [pinia, router],
    },
  })

  return { wrapper, router }
}

describe('ProfileView email change', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    api.get.mockResolvedValue({
      data: {
        data: {
          name: 'Pengguna',
          email: 'current@example.test',
          roles: ['STUDENT'],
          created_at: '2026-12-13T10:00:00Z',
        },
        email_change: { pending_email: null },
      },
    })
  })

  it('requests, resends, and verifies a code before requiring login again', async () => {
    api.post
      .mockResolvedValueOnce({
        data: {
          message: 'Kode verifikasi dikirim.',
          data: { pending_email: 'new@example.test' },
        },
      })
      .mockResolvedValueOnce({
        data: {
          message: 'Kode baru dikirim.',
          data: { pending_email: 'new@example.test' },
        },
      })
      .mockResolvedValueOnce({ data: { message: 'Email diperbarui.' } })

    const { wrapper, router } = await mountProfile()
    await flushPromises()

    await wrapper.get('#profile-new-email').setValue('new@example.test')
    await wrapper.get('#email-change-current-password').setValue('CurrentPassword123!')
    await wrapper.get('.email-change-form').trigger('submit')
    await flushPromises()

    expect(api.post).toHaveBeenNthCalledWith(1, '/profile/email-change', {
      new_email: 'new@example.test',
      current_password: 'CurrentPassword123!',
    })
    expect(wrapper.text()).toContain('new@example.test')

    await wrapper.get('.email-change-verification button:last-child').trigger('click')
    await flushPromises()
    expect(api.post).toHaveBeenNthCalledWith(2, '/profile/email-change/resend')

    await wrapper.get('#email-change-code').setValue('123456')
    await wrapper.get('.email-change-verification button:first-child').trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenNthCalledWith(3, '/profile/email-change/verify', {
      code: '123456',
    })
    expect(router.currentRoute.value.name).toBe('login')
    expect(router.currentRoute.value.query).toEqual({ email_changed: '1' })
  })
})
