<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import DefaultLayout from '@/layouts/DefaultLayout.vue'
import StudentLayout from '@/layouts/StudentLayout.vue'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()

const layout = computed(() => {
  const isOperationalUser = auth.hasAnyRole([
    'SUPER_ADMIN',
    'ORGANIZATION_ADMIN',
    'CHECK_IN_OFFICER',
  ])

  if (route.name === 'dashboard' && isOperationalUser) {
    return DefaultLayout
  }

  return route.meta.layout === 'student' ? StudentLayout : DefaultLayout
})
</script>

<template>
  <component :is="layout" />
</template>
