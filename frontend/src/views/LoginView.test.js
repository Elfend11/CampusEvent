import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import api from '@/services/api'
import LoginView from '@/views/LoginView.vue'

vi.mock('@/services/api', () => ({
  default: {
    post: vi.fn(),
  },
}))

vi.mock('axios', () => ({
  default: {
    get: vi.fn().mockResolvedValue({}),
  },
}))

const routes = [
  { path: '/login', name: 'login', component: LoginView },
  { path: '/dashboard', name: 'dashboard', component: { template: '<div />' } },
  { path: '/events', name: 'events', component: { template: '<div />' } },
  { path: '/tickets', name: 'tickets', component: { template: '<div />' } },
  { path: '/register', name: 'register', component: { template: '<div />' } },
  { path: '/register/student', name: 'register-student', component: { template: '<div />' } },
  { path: '/verify-email', name: 'verify-email', component: { template: '<div />' } },
]

async function mountLogin(path = '/login') {
  const pinia = createPinia()
  setActivePinia(pinia)
  const router = createRouter({
    history: createMemoryHistory(),
    routes,
  })

  await router.push(path)
  await router.isReady()

  const wrapper = mount(LoginView, {
    global: {
      plugins: [pinia, router],
    },
  })

  return { wrapper, router }
}

describe('LoginView redirects', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('returns to the originally requested route after login', async () => {
    api.post.mockResolvedValueOnce({
      data: { data: { id: 2, name: 'Pengguna', roles: ['STUDENT'] } },
    })

    const { wrapper, router } = await mountLogin('/login?redirect=/events')

    await wrapper.get('#email').setValue('user@campusevent.test')
    await wrapper.get('#password').setValue('secret')
    await wrapper.get('form').trigger('submit')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/auth/login', {
      email: 'user@campusevent.test',
      password: 'secret',
    })
    expect(router.currentRoute.value.name).toBe('events')
  })

  it('explains that the previous session expired', async () => {
    const { wrapper } = await mountLogin('/login?expired=1&redirect=/tickets')

    expect(wrapper.text()).toContain('Sesi Anda berakhir')
    expect(wrapper.text()).toContain('masuk kembali')
  })

  it('explains that the email changed and a fresh login is required', async () => {
    const { wrapper } = await mountLogin('/login?email_changed=1')

    expect(wrapper.text()).toContain('Email berhasil diperbarui. Silakan masuk kembali.')
  })

  it('defaults to the dashboard when no redirect target is provided', async () => {
    api.post.mockResolvedValueOnce({
      data: { data: { id: 3, name: 'Admin', roles: ['SUPER_ADMIN'] } },
    })

    const { wrapper, router } = await mountLogin()

    await wrapper.get('#email').setValue('admin@campusevent.test')
    await wrapper.get('#password').setValue('secret')
    await wrapper.get('form').trigger('submit')
    await flushPromises()

    expect(router.currentRoute.value.name).toBe('dashboard')
  })
})
