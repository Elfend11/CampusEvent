<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import DefaultLayout from '@/layouts/DefaultLayout.vue'
import OfficerLayout from '@/layouts/OfficerLayout.vue'
import StudentLayout from '@/layouts/StudentLayout.vue'
import { useAuthStore } from '@/stores/auth'

const ADMIN_ROLES = ['SUPER_ADMIN', 'ORGANIZATION_ADMIN']
const OPERATIONAL_ROLES = [...ADMIN_ROLES, 'CHECK_IN_OFFICER']

// Routes that belong to the management panel. Event exploration is public by
// default, but admins keep the management navbar while browsing events.
const ADMIN_ROUTES = new Set([
  'organizations',
  'organization-detail',
  'manage-events',
  'event-create',
  'event-edit',
  'event-report',
  'manage-check-in-officers',
  'events',
  'event-detail',
])

const route = useRoute()
const auth = useAuthStore()

const isAdmin = computed(() => auth.hasAnyRole(ADMIN_ROLES))
const isOperationalUser = computed(() => auth.hasAnyRole(OPERATIONAL_ROLES))
const isOfficerOnly = computed(
  () =>
    auth.hasRole('CHECK_IN_OFFICER') &&
    !auth.hasAnyRole(ADMIN_ROLES),
)

const layout = computed(() => {
  if (route.meta.layout === 'officer') {
    return OfficerLayout
  }

  if (isOfficerOnly.value && ['officer-dashboard', 'check-in', 'profile'].includes(route.name)) {
    return OfficerLayout
  }

  if (route.name === 'profile' && isAdmin.value) {
    return DefaultLayout
  }

  if (route.name === 'dashboard' && isOperationalUser.value) {
    return DefaultLayout
  }

  if (isAdmin.value && ADMIN_ROUTES.has(route.name)) {
    return DefaultLayout
  }

  return route.meta.layout === 'student' ? StudentLayout : DefaultLayout
})
</script>

<template>
  <component :is="layout" />
</template>
