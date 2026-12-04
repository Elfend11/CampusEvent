<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { formatDateTime } from '@/utils/format'

const auth = useAuthStore()

const dashboard = ref(null)
const loading = ref(false)
const error = ref(null)

const statusLabels = {
  APPROVED: 'Aktif',
  PENDING: 'Menunggu verifikasi',
  REJECTED: 'Ditolak',
  DISABLED: 'Dinonaktifkan',
}

const statusTones = {
  APPROVED: 'green',
  PENDING: 'amber',
  REJECTED: 'red',
  DISABLED: 'neutral',
}

const status = computed(() => dashboard.value?.status ?? null)
const isActive = computed(() => dashboard.value?.active === true)
const isDisabled = computed(() => status.value === 'DISABLED')

async function load() {
  loading.value = true
  error.value = null

  try {
    const { data } = await api.get('/officer/dashboard')
    dashboard.value = data.data
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Gagal memuat portal petugas.'
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="officer-dashboard" aria-labelledby="officer-dashboard-title">
    <header class="dash-head">
      <div>
        <p class="eyebrow">Portal petugas check-in</p>
        <h1 id="officer-dashboard-title" class="dash-head__title">Halo, {{ auth.user?.name }}</h1>
        <p class="dash-head__email">{{ auth.user?.email }}</p>
      </div>

      <div class="dash-head__actions">
        <AppBadge v-if="status" :tone="statusTones[status] ?? 'neutral'" dot>
          {{ statusLabels[status] ?? status }}
        </AppBadge>
        <AppButton :to="{ name: 'check-in' }" size="sm" :disabled="!isActive">
          Buka check-in
        </AppButton>
      </div>
    </header>

    <div v-if="loading" class="dash-skeleton" aria-hidden="true">
      <div class="dash-skeleton__stats">
        <AppSkeleton v-for="n in 3" :key="n" height="6rem" radius="var(--radius-lg)" />
      </div>
      <AppSkeleton height="12rem" radius="var(--radius-xl)" />
    </div>

    <AppAlert v-else-if="error" variant="error" title="Portal petugas belum bisa dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <template v-else-if="dashboard">
      <AppAlert v-if="isDisabled" variant="warning" title="Akses petugas dinonaktifkan">
        Admin platform telah menonaktifkan akses scan Anda. Riwayat check-in tetap dapat dilihat,
        tetapi validasi tiket baru tidak tersedia.
      </AppAlert>
      <AppAlert v-else-if="!isActive" variant="warning" title="Penugasan belum aktif">
        Akun Anda sudah terdaftar sebagai petugas, tetapi belum memiliki organisasi aktif. Hubungi
        admin platform untuk menyelesaikan penugasan.
      </AppAlert>

      <div class="stat-grid">
        <div class="stat-tile">
          <span class="stat-tile__value">{{ dashboard.assigned_events_count }}</span>
          <span class="stat-tile__label">Event ditugaskan</span>
        </div>
        <div class="stat-tile">
          <span class="stat-tile__value">{{ dashboard.check_ins_count }}</span>
          <span class="stat-tile__label">Total check-in</span>
        </div>
        <div class="stat-tile">
          <span class="stat-tile__value">{{ dashboard.organizations.length }}</span>
          <span class="stat-tile__label">Organisasi</span>
        </div>
      </div>

      <div class="dash-section">
        <div class="dash-section__head">
          <div>
            <h2 class="dash-section__title">Organisasi Anda</h2>
            <p class="dash-section__sub">Organisasi tempat Anda berwenang memvalidasi tiket.</p>
          </div>
        </div>

        <ul v-if="dashboard.organizations.length" class="dash-list">
          <li v-for="organization in dashboard.organizations" :key="organization.id">
            <div class="dash-list__main">
              <span class="dash-list__name">{{ organization.name }}</span>
              <span class="dash-list__meta">
                Disetujui {{ formatDateTime(organization.approved_at) }}
              </span>
            </div>
            <AppBadge tone="green" size="sm">Aktif</AppBadge>
          </li>
        </ul>
        <p v-else class="dash-empty">Belum ada organisasi yang ditugaskan.</p>
      </div>

      <div class="dash-section">
        <div class="dash-section__head">
          <div>
            <h2 class="dash-section__title">Event ditugaskan</h2>
            <p class="dash-section__sub">Event yang dapat Anda validasi tiketnya.</p>
          </div>
        </div>

        <ul v-if="dashboard.assigned_events.length" class="dash-list">
          <li v-for="event in dashboard.assigned_events" :key="event.id">
            <div class="dash-list__main">
              <span class="dash-list__name">{{ event.title }}</span>
              <span class="dash-list__meta">
                {{ event.organization_name }} · {{ formatDateTime(event.event_start) }} ·
                {{ event.location }}
              </span>
            </div>
            <RouterLink :to="{ name: 'officer-event-report', params: { id: event.id } }" class="dash-list__link">
              Laporan
            </RouterLink>
            <RouterLink :to="{ name: 'check-in' }" class="dash-list__link">Check-in</RouterLink>
          </li>
        </ul>
        <p v-else class="dash-empty">Belum ada event yang ditugaskan untuk akun ini.</p>
      </div>

      <div class="dash-section">
        <div class="dash-section__head">
          <div>
            <h2 class="dash-section__title">Check-in terbaru</h2>
            <p class="dash-section__sub">Sepuluh validasi tiket terakhir yang Anda lakukan.</p>
          </div>
        </div>

        <ul v-if="dashboard.recent_check_ins.length" class="dash-list">
          <li v-for="record in dashboard.recent_check_ins" :key="record.id">
            <div class="dash-list__main">
              <span class="dash-list__name">{{ record.participant_name }}</span>
              <span class="dash-list__meta">
                {{ record.event_title }} · {{ formatDateTime(record.checked_in_at) }}
              </span>
            </div>
          </li>
        </ul>
        <p v-else class="dash-empty">Belum ada check-in yang tercatat.</p>
      </div>
    </template>
  </section>
</template>

<style scoped>
.officer-dashboard {
  width: 100%;
}

.dash-head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 1.25rem;
  padding-bottom: 1.4rem;
  border-bottom: 1px solid var(--border);
}

.dash-head__title {
  margin: 0;
  font-size: clamp(1.85rem, 3.8vw, 2.6rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.1;
}

.dash-head__email {
  margin: 0.3rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
}

.dash-head__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
}

.dash-skeleton {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  margin-top: 1.5rem;
}

.dash-skeleton__stats,
.stat-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr));
  gap: 0.75rem;
}

.stat-grid {
  margin-top: 1.5rem;
}

.stat-tile {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  padding: 1.1rem 1.2rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.stat-tile__value {
  font-size: 1.8rem;
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.1;
}

.stat-tile__label {
  color: var(--muted);
  font-size: var(--text-xs);
  font-weight: 600;
}

.dash-section {
  margin-top: 2rem;
  padding: clamp(1.25rem, 3vw, 1.75rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.dash-section__head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1rem;
}

.dash-section__title {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 700;
}

.dash-section__sub {
  margin: 0.25rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
}

.dash-list {
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.dash-list li {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.7rem 0;
  border-top: 1px solid var(--border);
}

.dash-list li:first-child {
  border-top: 0;
}

.dash-list__main {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.15rem;
}

.dash-list__name {
  overflow: hidden;
  font-size: var(--text-sm);
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dash-list__meta {
  overflow: hidden;
  color: var(--muted);
  font-size: var(--text-xs);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dash-list__link {
  flex-shrink: 0;
  color: var(--brand-700);
  font-size: var(--text-xs);
  font-weight: 600;
}

.dash-list__link:hover {
  color: var(--brand);
}

.dash-empty {
  margin: 0;
  padding: 0.75rem 0;
  color: var(--muted);
  font-size: var(--text-sm);
}
</style>
