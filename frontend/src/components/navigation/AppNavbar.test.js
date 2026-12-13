import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'
import { createRouter, createMemoryHistory } from 'vue-router'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import AppNavbar from '@/components/navigation/AppNavbar.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn().mockResolvedValue({}),
  },
}))

const routes = [
  { path: '/', name: 'home', component: { template: '<div />' } },
  { path: '/login', name: 'login', component: { template: '<div />' } },
  { path: '/register', name: 'register', component: { template: '<div />' } },
  { path: '/dashboard', name: 'dashboard', component: { template: '<div />' } },
  { path: '/organizations', name: 'organizations', component: { template: '<div />' } },
  { path: '/profile', name: 'profile', component: { template: '<div />' } },
  { path: '/events', name: 'events', component: { template: '<div />' } },
  { path: '/tickets', name: 'tickets', component: { template: '<div />' } },
  { path: '/staff/invitations', name: 'staff-invitations', component: { template: '<div />' } },
  { path: '/manage/events', name: 'manage-events', component: { template: '<div />' } },
  { path: '/organizations/:id', name: 'organization-detail', component: { template: '<div />' } },
  { path: '/cio-transfers', name: 'cio-transfers', component: { template: '<div />' } },
  { path: '/admin/cio-transfers', name: 'admin-cio-transfers', component: { template: '<div />' } },
  { path: '/staff/organizations', name: 'staff-organizations', component: { template: '<div />' } },
]

async function mountNavbar(user, path = '/') {
  const pinia = createPinia()
  setActivePinia(pinia)
  const auth = useAuthStore()
  auth.user = user
  auth.initialized = true

  const router = createRouter({
    history: createMemoryHistory(),
    routes,
  })

  await router.push(path)
  await router.isReady()

  const wrapper = mount(AppNavbar, {
    global: {
      plugins: [pinia, router],
      stubs: {
        Teleport: true,
        Transition: false,
      },
    },
  })

  return { wrapper, auth, router }
}

const staffUser = {
  id: 4,
  name: 'Staff Demo',
  email: 'staff@campusevent.test',
  roles: ['STUDENT'],
  cio_organizations: [],
  staff_events: [{ id: 15, title: 'Seminar' }],
}

describe('global AppNavbar', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    document.body.style.overflow = ''
  })

  it('renders the simplified Admin menu exactly once', async () => {
    const { wrapper } = await mountNavbar({
      id: 1,
      name: 'Admin Demo',
      email: 'admin@campusevent.test',
      roles: ['SUPER_ADMIN'],
      cio_organizations: [],
      staff_events: [],
    })

    const text = wrapper.text()
    expect(text).toContain('Dashboard')
    expect(text).toContain('Manajemen Organisasi')
    expect(text).toContain('Lihat Situs')
    expect(text).toContain('Profil Admin')
    expect(text).toContain('Review Transfer CIO')
    expect(text).not.toContain('Pengajuan Organisasi')
    expect(text).not.toContain('Undangan Staff')

    const desktopLinks = wrapper.findAll('.desktop-nav .nav-link')
    expect(desktopLinks.map((link) => link.text())).toEqual([
      'Dashboard',
      'Manajemen Organisasi',
      'Review Transfer CIO',
      'Profil Admin',
      'Lihat Situs',
    ])
  })

  it('renders exactly the four CIO menu items', async () => {
    const { wrapper } = await mountNavbar({
      id: 3,
      name: 'CIO Demo',
      email: 'cio@campusevent.test',
      roles: ['STUDENT'],
      cio_organizations: [{ id: 12, name: 'CampusEvent Demo Organization' }],
      staff_events: [],
    })

    const links = wrapper.findAll('.desktop-nav .nav-link')
    expect(links.map((link) => link.text())).toEqual([
      'Dashboard',
      'Organisasi',
      'Transfer CIO',
      'Lihat Situs',
    ])
    expect(wrapper.text()).not.toContain('Jelajahi Event')
    expect(wrapper.text()).not.toContain('Kelola Event')
  })

  it('renders exactly the four Staff navigation items including the invitation inbox', async () => {
    const { wrapper } = await mountNavbar(staffUser)

    const links = wrapper.findAll('.desktop-nav .nav-link')
    expect(links.map((link) => link.text())).toEqual([
      'Beranda',
      'Organisasi',
      'Undangan Staff',
      'Lihat Situs',
    ])
    expect(wrapper.text()).not.toContain('Kelola Event')
    expect(wrapper.text()).not.toContain('Transfer CIO')
  })

  it('keeps CIO navigation when the same account also has a Staff assignment', async () => {
    const { wrapper } = await mountNavbar({
      ...staffUser,
      cio_organizations: [{ id: 12, name: 'Himpunan' }],
    })

    const links = wrapper.findAll('.desktop-nav .nav-link')
    expect(links.map((link) => link.text())).toEqual([
      'Dashboard',
      'Organisasi',
      'Transfer CIO',
      'Lihat Situs',
    ])
    expect(wrapper.find('.context-tag').text()).toBe('CIO')
  })

  it('renders public navigation for users without duplicate public layouts', async () => {
    const { wrapper } = await mountNavbar({
      id: 2,
      name: 'User Demo',
      email: 'user@campusevent.test',
      roles: ['STUDENT'],
      cio_organizations: [],
      staff_events: [],
    })

    expect(wrapper.findAll('header')).toHaveLength(1)
    const links = wrapper.findAll('.desktop-nav .nav-link')
    expect(links.map((link) => link.text())).toEqual([
      'Beranda',
      'Jelajahi Event',
      'Dashboard',
      'Tiket',
    ])
    expect(wrapper.text()).not.toContain('Undangan Staff')
    expect(wrapper.text()).not.toContain('Organisasi')
    expect(wrapper.text()).not.toContain('Kelola Event')

    // A pending invitee is not Staff yet, so the inbox lives in the account
    // menu rather than the primary dashboard menu.
    await wrapper.get('.account-trigger').trigger('click')
    const invitationLink = wrapper
      .findAll('.account-menu a')
      .find((link) => link.text() === 'Undangan Staff')
    expect(invitationLink.attributes('href')).toBe('/staff/invitations')

    wrapper.unmount()
  })

  it('shows the invitation inbox in the account menu for CIO candidates too', async () => {
    const { wrapper } = await mountNavbar({
      id: 3,
      name: 'CIO Demo',
      email: 'cio@campusevent.test',
      roles: ['STUDENT'],
      cio_organizations: [{ id: 12, name: 'CampusEvent Demo Organization' }],
      staff_events: [],
    })

    await wrapper.get('.account-trigger').trigger('click')

    expect(wrapper.find('.account-menu').text()).toContain('Undangan Staff')
    expect(wrapper.find('.desktop-nav').text()).not.toContain('Undangan Staff')

    wrapper.unmount()
  })

  it('opens and closes the mobile menu while locking and releasing page scroll', async () => {
    const { wrapper } = await mountNavbar(staffUser)

    expect(wrapper.find('.mobile-drawer').exists()).toBe(false)

    await wrapper.get('.menu-toggle').trigger('click')
    expect(wrapper.find('.mobile-drawer').exists()).toBe(true)
    expect(wrapper.get('.menu-toggle').attributes('aria-expanded')).toBe('true')
    expect(document.body.style.overflow).toBe('hidden')

    await wrapper.get('.menu-toggle').trigger('click')
    expect(wrapper.find('.mobile-drawer').exists()).toBe(false)
    expect(document.body.style.overflow).toBe('')

    await wrapper.get('.menu-toggle').trigger('click')
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    await flushPromises()

    expect(wrapper.find('.mobile-drawer').exists()).toBe(false)
    expect(document.body.style.overflow).toBe('')
  })

  it('closes the mobile menu after a navigation click', async () => {
    const { wrapper } = await mountNavbar(staffUser, '/staff/invitations')

    await wrapper.get('.menu-toggle').trigger('click')
    const invitationLink = wrapper
      .findAll('.drawer-link')
      .find((link) => link.text() === 'Undangan Staff')

    await invitationLink.trigger('click')
    await flushPromises()

    expect(wrapper.find('.mobile-drawer').exists()).toBe(false)
    expect(document.body.style.overflow).toBe('')
  })

  it('releases the scroll lock if the navbar unmounts while the menu is open', async () => {
    const { wrapper } = await mountNavbar(staffUser)

    await wrapper.get('.menu-toggle').trigger('click')
    expect(document.body.style.overflow).toBe('hidden')

    wrapper.unmount()
    expect(document.body.style.overflow).toBe('')
  })

  it('opens the account menu and logs out to the public home page', async () => {
    const { wrapper, auth, router } = await mountNavbar(staffUser)

    await wrapper.get('.account-trigger').trigger('click')
    expect(wrapper.find('.account-menu').exists()).toBe(true)

    await wrapper.get('.logout-button').trigger('click')
    await flushPromises()

    expect(auth.user).toBeNull()
    expect(router.currentRoute.value.name).toBe('home')
    expect(wrapper.find('.account-menu').exists()).toBe(false)
  })

  it('still redirects home when the logout request fails', async () => {
    api.post.mockRejectedValueOnce(new Error('offline'))

    const { wrapper, auth, router } = await mountNavbar(staffUser)

    await wrapper.get('.account-trigger').trigger('click')
    await wrapper.get('.logout-button').trigger('click')
    await flushPromises()

    expect(auth.user).toBeNull()
    expect(router.currentRoute.value.name).toBe('home')
  })
})
