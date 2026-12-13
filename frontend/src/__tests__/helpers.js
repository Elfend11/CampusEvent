import { flushPromises, mount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'

const linkTargets = [
  'events',
  'event-detail',
  'event-report',
  'check-in',
  'registrations',
  'tickets',
  'ticket-detail',
  'login',
  'dashboard',
  'payment',
  'staff-invitations',
  'staff-organizations',
  'manage-events',
]

export async function mountRoute(component, path, pinia) {
  // Mount at a concrete path while registering the dynamic route pattern so
  // useRoute().params is populated (for example /payments/5 -> /payments/:id).
  const routePath = path.replace(/\/\d+(?=\/|$)/, '/:id')

  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: routePath, component },
      ...linkTargets.map((name) => ({
        path: `/stub-${name}/:id?`,
        name,
        component: { template: '<div />' },
      })),
    ],
  })

  await router.push(path)
  await router.isReady()

  const wrapper = mount(component, {
    global: {
      plugins: [pinia, router],
    },
  })

  await flushPromises()

  return { wrapper, router }
}
