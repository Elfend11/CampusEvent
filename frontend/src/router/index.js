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
      path: '/verify-email',
      name: 'verify-email',
      component: () => import('@/views/VerifyEmailView.vue'),
      meta: { guestOnly: true, layout: 'student' },
    },
    {
      path: '/register/officer',
      redirect: { name: 'register-student' },
    },
    {
      path: '/officer',
      redirect: { name: 'dashboard' },
    },
    {
      path: '/officer/reports/events/:id',
      redirect: { name: 'dashboard' },
    },
    {
      path: '/admin/check-in-officers',
      redirect: { name: 'dashboard' },
    },
    {
      path: '/dashboard',
      name: 'dashboard',
      component: () => import('@/views/DashboardRouteView.vue'),
      meta: { requiresAuth: true, layout: 'student' },
    },
    {
      path: '/staff/invitations',
      name: 'staff-invitations',
      component: () => import('@/views/staff/StaffInvitationsView.vue'),
      // Pending invitees are not Staff yet, so this inbox only needs an
      // authenticated account. Operational Staff pages verify accepted
      // assignments separately.
      meta: { requiresAuth: true },
    },
    {
      path: '/staff/organizations',
      name: 'staff-organizations',
      component: () => import('@/views/staff/StaffOrganizationView.vue'),
      meta: { requiresAuth: true, requiresStaff: true },
    },
    {
      path: '/profile',
      name: 'profile',
      component: () => import('@/views/ProfileView.vue'),
      meta: { requiresAuth: true, layout: 'student' },
    },
    {
      path: '/organization-applications',
      name: 'organization-applications',
      component: () => import('@/views/organizations/OrganizationApplicationView.vue'),
      meta: { requiresAuth: true, roles: ['STUDENT'], layout: 'student' },
    },
    {
      path: '/admin/organization-applications',
      name: 'admin-organization-applications',
      redirect: { name: 'organizations', query: { tab: 'pending' } },
      meta: { requiresAuth: true, roles: ['SUPER_ADMIN'] },
    },
    {
      path: '/cio-transfers',
      name: 'cio-transfers',
      component: () => import('@/views/organizations/CioTransfersView.vue'),
      meta: { requiresAuth: true, layout: 'student' },
    },
    {
      path: '/admin/cio-transfers',
      name: 'admin-cio-transfers',
      component: () => import('@/views/organizations/AdminCioTransfersView.vue'),
      meta: { requiresAuth: true, roles: ['SUPER_ADMIN'] },
    },
    {
      path: '/organizations',
      name: 'organizations',
      component: () => import('@/views/organizations/OrganizationsView.vue'),
      meta: { requiresAuth: true, requiresOrganizationAccess: true },
    },
    {
      path: '/organizations/:id',
      name: 'organization-detail',
      component: () => import('@/views/organizations/OrganizationDetailView.vue'),
      meta: { requiresAuth: true, requiresOrganizationAccess: true },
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
      meta: { requiresAuth: true, requiresStaff: true },
    },
    {
      path: '/manage/events',
      name: 'manage-events',
      component: () => import('@/views/events/ManageEventsView.vue'),
      meta: { requiresAuth: true, requiresCio: true },
    },
    {
      path: '/manage/events/new',
      name: 'event-create',
      component: () => import('@/views/events/EventFormView.vue'),
      meta: { requiresAuth: true, requiresCio: true },
    },
    {
      path: '/manage/events/:id/edit',
      name: 'event-edit',
      component: () => import('@/views/events/EventFormView.vue'),
      meta: { requiresAuth: true, requiresCio: true },
    },
    {
      path: '/reports/events/:id',
      name: 'event-report',
      component: () => import('@/views/reports/ReportView.vue'),
      meta: { requiresAuth: true, requiresCioOrStaff: true },
    },
  ],
})

async function loadAcceptedStaffEvents(auth) {
  try {
    const { data } = await api.get('/staff/events')
    const events = data?.data ?? []
    auth.user = {
      ...auth.user,
      staff_events: events,
    }

    return { events, status: 'ok' }
  } catch (error) {
    auth.user = {
      ...auth.user,
      staff_events: [],
    }

    return {
      events: [],
      status: error.response?.status === 401 ? 'unauthenticated' : 'error',
    }
  }
}

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.fetchUser()
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  const isAdmin = auth.hasRole('SUPER_ADMIN')
  const isCio = auth.isCio

  // Staff dashboard context is resolved from the accepted assignments already
  // loaded with the authenticated user. Admin and CIO contexts never get sent
  // to the Staff workspace. The target Staff route re-verifies the assignment.
  if (!isAdmin && !isCio && auth.isStaff && to.name === 'dashboard') {
    return { name: 'staff-organizations' }
  }

  if (auth.isStaff && !isCio && to.name === 'cio-transfers') {
    return { name: 'staff-organizations' }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'dashboard' }
  }

  if (to.meta.roles && !to.meta.roles.some((role) => auth.roles.includes(role))) {
    return { name: 'dashboard' }
  }

  if (to.meta.requiresOrganizationAccess && !isAdmin && !isCio) {
    return { name: 'dashboard' }
  }

  if (to.meta.requiresCio && !isCio) {
    return { name: 'dashboard' }
  }

  // Operational Staff routes and Staff report access must be backed by at
  // least one assignment that is still ACCEPTED on the server. Fail closed
  // when the context cannot be refreshed instead of exposing a Staff page.
  const needsStaffValidation = !isAdmin
    && !isCio
    && (to.meta.requiresStaff || to.meta.requiresCioOrStaff)

  if (needsStaffValidation) {
    const { events, status } = await loadAcceptedStaffEvents(auth)

    if (status === 'unauthenticated') {
      return { name: 'login', query: { redirect: to.fullPath } }
    }

    if (status !== 'ok' || events.length === 0) {
      return { name: 'dashboard' }
    }

    if (to.meta.requiresCioOrStaff) {
      const eventIds = events.map((event) => String(event.id))

      if (!eventIds.includes(String(to.params.id))) {
        return { name: 'dashboard' }
      }
    }
  }

  if (to.meta.requiresStaff && (isAdmin || isCio || !auth.isStaff)) {
    return { name: 'dashboard' }
  }

  if (to.meta.requiresCioOrStaff && !isCio && !auth.isStaff) {
    return { name: 'dashboard' }
  }

  return true
})

export default router
