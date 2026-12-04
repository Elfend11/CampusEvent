import { createRouter, createWebHistory } from 'vue-router'

import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import HomeView from '@/views/HomeView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) {
      return savedPosition
    }

    if (to.hash) {
      return { el: to.hash, top: 96, behavior: 'smooth' }
    }

    return { top: 0 }
  },
  routes: [
    {
      path: '/',
      name: 'home',
      component: HomeView,
      meta: { layout: 'student', bleed: true },
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/LoginView.vue'),
      meta: { guestOnly: true, layout: 'student' },
    },
    {
      path: '/register',
      name: 'register',
      component: () => import('@/views/RegisterView.vue'),
      meta: { guestOnly: true, layout: 'student' },
    },
    {
      path: '/register/student',
      name: 'register-student',
      component: () => import('@/views/RegisterStudentView.vue'),
      meta: { guestOnly: true, layout: 'student' },
    },
    {
      path: '/register/officer',
      name: 'register-officer',
      component: () => import('@/views/RegisterOfficerView.vue'),
      meta: { guestOnly: true, layout: 'student' },
    },
    {
      path: '/verify-email',
      name: 'verify-email',
      component: () => import('@/views/VerifyEmailView.vue'),
      meta: { guestOnly: true, layout: 'student' },
    },
    {
      path: '/dashboard',
      name: 'dashboard',
      component: () => import('@/views/DashboardView.vue'),
      meta: { requiresAuth: true, layout: 'student' },
    },
    {
      path: '/profile',
      name: 'profile',
      component: () => import('@/views/ProfileView.vue'),
      meta: { requiresAuth: true, layout: 'student' },
    },
    {
      path: '/organizations',
      name: 'organizations',
      component: () => import('@/views/organizations/OrganizationsView.vue'),
      meta: { requiresAuth: true, roles: ['SUPER_ADMIN', 'ORGANIZATION_ADMIN'] },
    },
    {
      path: '/organizations/:id',
      name: 'organization-detail',
      component: () => import('@/views/organizations/OrganizationDetailView.vue'),
      meta: { requiresAuth: true, roles: ['SUPER_ADMIN', 'ORGANIZATION_ADMIN'] },
    },
    {
      path: '/events',
      name: 'events',
      component: () => import('@/views/events/EventsView.vue'),
      meta: { layout: 'student' },
    },
    {
      path: '/events/:id',
      name: 'event-detail',
      component: () => import('@/views/events/EventDetailView.vue'),
      meta: { layout: 'student' },
    },
    {
      path: '/registrations',
      name: 'registrations',
      component: () => import('@/views/registrations/MyRegistrationsView.vue'),
      meta: { requiresAuth: true, layout: 'student' },
    },
    {
      path: '/payments/:id',
      name: 'payment',
      component: () => import('@/views/payments/PaymentView.vue'),
      meta: { requiresAuth: true, layout: 'student' },
    },
    {
      path: '/tickets',
      name: 'tickets',
      component: () => import('@/views/tickets/MyTicketsView.vue'),
      meta: { requiresAuth: true, layout: 'student' },
    },
    {
      path: '/tickets/:id',
      name: 'ticket-detail',
      component: () => import('@/views/tickets/TicketView.vue'),
      meta: { requiresAuth: true, layout: 'student' },
    },
    {
      path: '/status',
      name: 'status',
      component: () => import('@/views/StatusView.vue'),
      meta: { layout: 'student' },
    },
    {
      path: '/check-in',
      name: 'check-in',
      component: () => import('@/views/checkin/CheckInView.vue'),
      meta: { requiresAuth: true, roles: ['CHECK_IN_OFFICER'], requiresActiveOfficer: true },
    },
    {
      path: '/officer',
      name: 'officer-dashboard',
      component: () => import('@/views/OfficerDashboardView.vue'),
      meta: { requiresAuth: true, roles: ['CHECK_IN_OFFICER'], layout: 'officer' },
    },
    {
      path: '/admin/check-in-officers',
      name: 'manage-check-in-officers',
      component: () => import('@/views/checkin/CheckInOfficersView.vue'),
      meta: { requiresAuth: true, roles: ['SUPER_ADMIN'] },
    },
    {
      path: '/manage/events',
      name: 'manage-events',
      component: () => import('@/views/events/ManageEventsView.vue'),
      meta: { requiresAuth: true, roles: ['SUPER_ADMIN', 'ORGANIZATION_ADMIN'] },
    },
    {
      path: '/manage/events/new',
      name: 'event-create',
      component: () => import('@/views/events/EventFormView.vue'),
      meta: { requiresAuth: true, roles: ['SUPER_ADMIN', 'ORGANIZATION_ADMIN'] },
    },
    {
      path: '/manage/events/:id/edit',
      name: 'event-edit',
      component: () => import('@/views/events/EventFormView.vue'),
      meta: { requiresAuth: true, roles: ['SUPER_ADMIN', 'ORGANIZATION_ADMIN'] },
    },
    {
      path: '/reports/events/:id',
      name: 'event-report',
      component: () => import('@/views/reports/ReportView.vue'),
      meta: { requiresAuth: true, roles: ['SUPER_ADMIN', 'ORGANIZATION_ADMIN'] },
    },
    {
      path: '/officer/reports/events/:id',
      name: 'officer-event-report',
      component: () => import('@/views/reports/ReportView.vue'),
      meta: { requiresAuth: true, roles: ['CHECK_IN_OFFICER'], layout: 'officer' },
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.fetchUser()
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  const isOfficerOnly =
    auth.hasRole('CHECK_IN_OFFICER') &&
    !auth.hasAnyRole(['SUPER_ADMIN', 'ORGANIZATION_ADMIN'])

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: isOfficerOnly ? 'officer-dashboard' : 'dashboard' }
  }

  if (to.meta.roles && !to.meta.roles.some((role) => auth.roles.includes(role))) {
    return { name: isOfficerOnly ? 'officer-dashboard' : 'dashboard' }
  }

  if (to.meta.requiresActiveOfficer) {
    if (auth.hasAnyRole(['SUPER_ADMIN', 'ORGANIZATION_ADMIN'])) {
      return { name: 'dashboard' }
    }

    try {
      await api.get('/check-in/events')
    } catch (error) {
      if (error.response?.status === 401) {
        return { name: 'login', query: { redirect: to.fullPath } }
      }

      if (error.response?.status === 403) {
        return { name: 'officer-dashboard' }
      }

      throw error
    }
  }

  // Check-in officers use their own portal instead of the student dashboard.
  if (isOfficerOnly && to.name === 'dashboard') {
    return { name: 'officer-dashboard' }
  }

  return true
})

export default router
