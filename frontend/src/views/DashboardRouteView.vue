<script setup>
import { onMounted, ref } from 'vue'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import DashboardView from '@/views/DashboardView.vue'
import StaffOrganizationView from '@/views/staff/StaffOrganizationView.vue'

const auth = useAuthStore()
const activeStaffEvents = ref([])
const loading = ref(true)
const error = ref(null)

function hasStaffContext() {
  return auth.isAuthenticated
    && !auth.isCio
    && !auth.hasRole('SUPER_ADMIN')
    && auth.isStaff
}

async function loadContext() {
  loading.value = true
  error.value = null
  activeStaffEvents.value = []

  // Admin, CIO, and ordinary users must not trigger /staff/events. Only an
  // already-known Staff context needs a fresh assignment check.
  if (!hasStaffContext()) {
    loading.value = false
    return
  }

  try {
    const { data } = await api.get('/staff/events')
    const events = data?.data ?? []
    activeStaffEvents.value = events
    auth.user = {
      ...auth.user,
      staff_events: events,
    }
  } catch (requestError) {
    activeStaffEvents.value = []
    error.value =
      requestError.response?.data?.message
      ?? 'Konteks penugasan Staff belum dapat dimuat.'
  } finally {
    loading.value = false
  }
}

onMounted(loadContext)
</script>

<template>
  <AppAlert v-if="error" variant="error" title="Konteks Staff belum dapat dimuat">
    {{ error }}
    <template #actions>
      <AppButton size="sm" variant="secondary" @click="loadContext">Coba lagi</AppButton>
    </template>
  </AppAlert>
  <StaffOrganizationView v-else-if="!loading && activeStaffEvents.length > 0" />
  <AppSkeleton v-else-if="loading" height="20rem" radius="var(--radius-xl)" />
  <DashboardView v-else />
</template>
