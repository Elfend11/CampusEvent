<script setup>
import { RouterView } from 'vue-router'

import AppNavbar from '@/components/navigation/AppNavbar.vue'
</script>

<template>
  <div class="app-shell">
    <AppNavbar />
    <main id="main" class="app-main" tabindex="-1">
      <RouterView />
    </main>
    <footer class="app-footer">
      <span>&copy; {{ new Date().getFullYear() }} CampusEvent</span>
      <span>Sistem Informasi Manajemen Event Kampus</span>
    </footer>
  </div>
</template>

<style scoped>
.app-shell {
  min-height: 100vh;
  background: var(--bg);
}

.app-main {
  min-height: calc(100vh - 66px);
}

.app-footer {
  display:flex;
  justify-content:center;
  gap:.75rem;
  flex-wrap:wrap;
  padding:1.1rem 1rem;
  border-top:1px solid var(--border);
  background:var(--surface);
  color:var(--muted);
  font-size:.78rem;
  text-align:center;
}
</style>
