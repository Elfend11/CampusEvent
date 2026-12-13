<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import {
  formatCurrencyAmount,
  formatDateTime,
  registrationStatusLabel,
} from '@/utils/format'

const auth = useAuthStore()

const report = ref(null)
const loading = ref(false)
const error = ref(null)

const roleLabels = {
  SUPER_ADMIN: 'Admin platform',
  ORGANIZATION_ADMIN: 'Admin organisasi',
  STUDENT: 'Mahasiswa',
  STAFF: 'Staff event',
}

const roleTones = {
  SUPER_ADMIN: 'teal',
  ORGANIZATION_ADMIN: 'blue',
  STUDENT: 'neutral',
}

const isAdmin = computed(() => auth.hasRole('SUPER_ADMIN'))
const isCio = computed(() => auth.isCio)
const isOfficer = computed(() => auth.isStaff)
const isStudent = computed(() => auth.hasRole('STUDENT'))

const quickActions = computed(() => {
  const actions = []

  if (isAdmin.value) {
    actions.push({ label: 'Manajemen Organisasi', to: { name: 'organizations' }, variant: 'primary' })
  }

  if (isCio.value) {
    const organization = auth.user?.cio_organizations?.[0]
    actions.push({
      label: 'Kelola event',
      to: organization
        ? { name: 'organization-detail', params: { id: organization.id }, query: { tab: 'events' } }
        : { name: 'organizations' },
      variant: 'primary',
    })
    actions.push({ label: 'Organisasi', to: { name: 'organizations' }, variant: 'secondary' })
  }

  if (isOfficer.value) {
    actions.push({ label: 'Buka check-in', to: { name: 'check-in' }, variant: 'secondary' })
  }

  if (isStudent.value && !isAdmin.value && !isCio.value && !isOfficer.value) {
    actions.push({ label: 'Jelajahi event', to: { name: 'events' }, variant: 'primary' })
    actions.push({ label: 'Tiket saya', to: { name: 'tickets' }, variant: 'secondary' })
    actions.push({ label: 'Registrasi saya', to: { name: 'registrations' }, variant: 'secondary' })
  }

  return actions
})

async function load() {
  loading.value = true
  error.value = null

  try {
    const { data } = await api.get('/reports/dashboard')
    report.value = data.data
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Gagal memuat dashboard.'
  } finally {
    loading.value = false
  }
}

onMounted(load)

const platformStats = computed(() => {
  const stats = report.value?.platform

  if (!stats) {
    return []
  }

  return [
    { label: 'Pengguna', value: stats.users_count, lead: true },
    { label: 'Event terbit', value: stats.published_events_count, lead: true },
    { label: 'Registrasi terkonfirmasi', value: stats.confirmed_registrations_count, lead: true },
    { label: 'Total pembayaran', value: formatCurrencyAmount(stats.paid_payments_total), lead: true },
    { label: 'Organisasi', value: stats.organizations_count },
    { label: 'Total event', value: stats.events_count },
    { label: 'Registrasi', value: stats.registrations_count },
    { label: 'Tiket', value: stats.tickets_count },
    { label: 'Tiket terpakai', value: stats.used_tickets_count },
    { label: 'Check-in', value: stats.check_ins_count },
  ]
})

const organizationStats = computed(() => {
  const stats = report.value?.organizations

  if (!stats) {
    return []
  }

  return [
    { label: 'Event', value: stats.events_count, lead: true },
    { label: 'Registrasi terkonfirmasi', value: stats.confirmed_registrations_count, lead: true },
    { label: 'Tiket', value: stats.tickets_count, lead: true },
    { label: 'Total pembayaran', value: formatCurrencyAmount(stats.paid_payments_total), lead: true },
    { label: 'Organisasi', value: stats.organizations_count },
    { label: 'Registrasi', value: stats.registrations_count },
    { label: 'Peserta hadir', value: stats.check_ins_count },
  ]
})

const studentStats = computed(() => {
  const stats = report.value?.student

  if (!stats) {
    return []
  }

  return [
    { label: 'Event tersedia', value: stats.available_events_count, lead: true },
    { label: 'Tiket aktif', value: stats.active_tickets_count, lead: true },
    { label: 'Riwayat kehadiran', value: stats.attended_count, lead: true },
    { label: 'Total pembayaran', value: formatCurrencyAmount(stats.paid_payments_total), lead: true },
    { label: 'Registrasi', value: stats.registrations_count },
    { label: 'Terkonfirmasi', value: stats.confirmed_registrations_count },
    { label: 'Tiket', value: stats.tickets_count },
  ]
})

function leadOf(stats) {
  return stats.filter((stat) => stat.lead)
}

function restOf(stats) {
  return stats.filter((stat) => !stat.lead)
}
</script>

<template>
  <section class="dashboard" aria-labelledby="dashboard-title">
    <header class="dash-head">
      <div class="dash-head__copy">
        <p class="eyebrow">Dashboard</p>
        <h1 id="dashboard-title" class="dash-head__title">Halo, {{ auth.user?.name }}</h1>
        <p class="dash-head__email">{{ auth.user?.email }}</p>

        <ul v-if="auth.roles.length" class="role-list">
          <li v-for="role in auth.roles" :key="role">
            {{ roleLabels[role] ?? role }}
          </li>
          <li v-if="isCio">CIO</li>
        </ul>
        <ul v-else-if="isCio" class="role-list">
          <li>CIO</li>
        </ul>
      </div>

      <div class="dash-head__actions">
        <AppButton
          v-for="action in quickActions"
          :key="action.label"
          :to="action.to"
          :variant="action.variant"
          size="sm"
        >
          {{ action.label }}
        </AppButton>
      </div>
    </header>

    <div v-if="loading" class="dash-skeleton" aria-hidden="true">
      <div class="dash-skeleton__stats">
        <AppSkeleton v-for="n in 4" :key="n" height="6.2rem" radius="var(--radius-lg)" />
      </div>
      <AppSkeleton height="16rem" radius="var(--radius-xl)" />
    </div>

    <AppAlert v-else-if="error" variant="error" title="Dashboard belum bisa dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <AppEmptyState
      v-else-if="!report"
      title="Belum ada ringkasan"
      description="Data dashboard akan muncul setelah ada aktivitas event dan registrasi."
    >
      <template #actions>
        <AppButton variant="secondary" @click="load">Muat ulang</AppButton>
        <AppButton :to="{ name: 'events' }">Jelajahi event</AppButton>
      </template>
    </AppEmptyState>

    <template v-else>
      <div v-if="report.platform" class="dash-section">
        <div class="dash-section__head">
          <div>
            <h2 class="dash-section__title">Ringkasan platform</h2>
            <p class="dash-section__sub">Kesehatan keseluruhan ekosistem CampusEvent.</p>
          </div>
          <AppBadge tone="teal" size="sm">Semua organisasi</AppBadge>
        </div>

        <div class="stat-lead">
          <div v-for="stat in leadOf(platformStats)" :key="stat.label" class="stat-tile">
            <span class="stat-tile__value">{{ stat.value }}</span>
            <span class="stat-tile__label">{{ stat.label }}</span>
          </div>
        </div>

        <dl class="stat-rest">
          <div v-for="stat in restOf(platformStats)" :key="stat.label">
            <dt>{{ stat.label }}</dt>
            <dd>{{ stat.value }}</dd>
          </div>
        </dl>

        <div class="admin-attention">
          <RouterLink
            :to="{ name: 'organizations', query: { tab: 'pending' } }"
            class="attention-card"
          >
            <span class="attention-card__value">
              {{ report.platform.pending_organization_applications_count ?? 0 }}
            </span>
            <span class="attention-card__label">Pengajuan menunggu persetujuan</span>
          </RouterLink>
          <RouterLink
            :to="{ name: 'organizations' }"
            class="attention-card"
          >
            <span class="attention-card__value">
              {{ report.platform.pending_cio_transfers_count ?? 0 }}
            </span>
            <span class="attention-card__label">Transfer CIO menunggu persetujuan</span>
          </RouterLink>
        </div>
      </div>

      <div v-if="report.organizations" class="dash-section">
        <div class="dash-section__head">
          <div>
            <h2 class="dash-section__title">Ringkasan organisasi</h2>
            <p class="dash-section__sub">Performa event dan partisipasi di organisasi Anda.</p>
          </div>
        </div>

        <div class="stat-lead">
          <div v-for="stat in leadOf(organizationStats)" :key="stat.label" class="stat-tile">
            <span class="stat-tile__value">{{ stat.value }}</span>
            <span class="stat-tile__label">{{ stat.label }}</span>
          </div>
        </div>

        <dl class="stat-rest">
          <div v-for="stat in restOf(organizationStats)" :key="stat.label">
            <dt>{{ stat.label }}</dt>
            <dd>{{ stat.value }}</dd>
          </div>
        </dl>

        <div v-if="report.organizations.organizations?.length" class="dash-list">
          <h3 class="dash-list__title">Organisasi terdaftar</h3>
          <ul>
            <li v-for="organization in report.organizations.organizations" :key="organization.id">
              <div class="dash-list__main">
                <span class="dash-list__name">{{ organization.name }}</span>
                <span class="dash-list__meta">{{ organization.events_count }} event</span>
              </div>
              <RouterLink :to="`/organizations/${organization.id}`" class="dash-list__link">
                Kelola
              </RouterLink>
            </li>
          </ul>
        </div>
      </div>

      <div v-if="report.staff" class="dash-section">
        <div class="dash-section__head">
          <div>
            <h2 class="dash-section__title">Ringkasan petugas</h2>
            <p class="dash-section__sub">Event yang ditugaskan untuk validasi tiket.</p>
          </div>
        </div>

        <div class="stat-lead stat-lead--pair">
          <div class="stat-tile">
            <span class="stat-tile__value">{{ report.staff.assigned_events_count }}</span>
            <span class="stat-tile__label">Event ditugaskan</span>
          </div>
          <div class="stat-tile">
            <span class="stat-tile__value">{{ report.staff.check_ins_count }}</span>
            <span class="stat-tile__label">Total check-in</span>
          </div>
        </div>

        <div v-if="report.staff.assigned_events?.length" class="dash-list">
          <h3 class="dash-list__title">Event ditugaskan</h3>
          <ul>
            <li v-for="event in report.staff.assigned_events" :key="event.id">
              <div class="dash-list__main">
                <span class="dash-list__name">{{ event.title }}</span>
                <span class="dash-list__meta">
                  {{ formatDateTime(event.event_start) }} · {{ event.location }}
                </span>
              </div>
              <RouterLink to="/check-in" class="dash-list__link">Check-in</RouterLink>
            </li>
          </ul>
        </div>

        <p v-else class="dash-empty">Belum ada event yang ditugaskan untuk akun ini.</p>
      </div>

      <div v-if="report.student && isStudent && !isAdmin && !isCio" class="dash-section">
        <div class="dash-section__head">
          <div>
            <h2 class="dash-section__title">Aktivitas mahasiswa</h2>
            <p class="dash-section__sub">Event, tiket, dan kehadiran yang tercatat di akun Anda.</p>
          </div>
          <AppButton :to="{ name: 'events' }" size="sm" variant="secondary">
            Cari event
          </AppButton>
        </div>

        <div class="stat-lead">
          <div v-for="stat in leadOf(studentStats)" :key="stat.label" class="stat-tile">
            <span class="stat-tile__value">{{ stat.value }}</span>
            <span class="stat-tile__label">{{ stat.label }}</span>
          </div>
        </div>

        <dl class="stat-rest">
          <div v-for="stat in restOf(studentStats)" :key="stat.label">
            <dt>{{ stat.label }}</dt>
            <dd>{{ stat.value }}</dd>
          </div>
        </dl>

        <div v-if="report.student.upcoming_events?.length" class="dash-list">
          <h3 class="dash-list__title">Event mendatang</h3>
          <ul>
            <li v-for="event in report.student.upcoming_events" :key="event.id">
              <div class="dash-list__main">
                <span class="dash-list__name">{{ event.title }}</span>
                <span class="dash-list__meta">
                  {{ formatDateTime(event.event_start) }} · {{ event.location }}
                </span>
              </div>
              <RouterLink :to="`/events/${event.id}`" class="dash-list__link">Lihat</RouterLink>
            </li>
          </ul>
        </div>

        <div v-if="report.student.recent_registrations?.length" class="dash-list">
          <h3 class="dash-list__title">Registrasi terbaru</h3>
          <ul>
            <li v-for="registration in report.student.recent_registrations" :key="registration.id">
              <div class="dash-list__main">
                <span class="dash-list__name">{{ registration.event?.title }}</span>
                <span class="dash-list__meta">
                  {{ registrationStatusLabel(registration.status) }} ·
                  {{ formatDateTime(registration.created_at) }}
                </span>
              </div>
              <div class="dash-list__actions">
                <RouterLink
                  v-if="registration.payment"
                  :to="`/payments/${registration.payment.id}`"
                  class="dash-list__link"
                >
                  Pembayaran
                </RouterLink>
                <RouterLink
                  v-if="registration.ticket"
                  :to="`/tickets/${registration.ticket.id}`"
                  class="dash-list__link"
                >
                  Tiket
                </RouterLink>
              </div>
            </li>
          </ul>
        </div>

        <p
          v-if="
            !report.student.upcoming_events?.length &&
            !report.student.recent_registrations?.length
          "
          class="dash-empty"
        >
          Belum ada aktivitas. Mulai dari halaman event untuk mendaftar kegiatan pertama Anda.
        </p>
      </div>
    </template>
  </section>
</template>

<style scoped>
.dashboard {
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
  gap: 0.5rem;
}

.dash-skeleton {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  margin-top: 1.5rem;
}

.dash-skeleton__stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr));
  gap: 0.75rem;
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
  gap: 0.75rem;
  margin-bottom: 1.25rem;
}

.dash-section__title {
  margin: 0;
  font-size: var(--text-lg);
  font-weight: 700;
  letter-spacing: var(--tracking-tight);
}

.dash-section__sub {
  margin: 0.3rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
}

.stat-lead {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(10.5rem, 1fr));
  gap: 0.75rem;
}

.stat-lead--pair {
  grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr));
}

.stat-tile {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  overflow: hidden;
  padding: 1.1rem 1.15rem;
  border: 1px solid var(--brand-100);
  border-radius: var(--radius-lg);
  background:
    linear-gradient(135deg, var(--brand-50), var(--surface) 72%);
}

.stat-tile::after {
  position: absolute;
  top: -1.5rem;
  right: -1.5rem;
  width: 4.5rem;
  height: 4.5rem;
  border: 1px solid var(--brand-100);
  border-radius: 50%;
  content: '';
}

.stat-tile__value {
  color: var(--text);
  font-size: clamp(1.5rem, 3vw, 2rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1;
  font-variant-numeric: tabular-nums;
}

.stat-tile__label {
  color: var(--muted);
  font-size: 0.72rem;
  font-weight: 600;
  line-height: 1.35;
}

.stat-rest {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr));
  gap: 0.5rem 1.25rem;
  margin: 1.1rem 0 0;
  padding-top: 1.1rem;
  border-top: 1px solid var(--border);
}

.stat-rest div {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 0.6rem;
}

.stat-rest dt {
  color: var(--muted);
  font-size: 0.75rem;
}

.stat-rest dd {
  margin: 0;
  color: var(--text);
  font-size: var(--text-sm);
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

.admin-attention {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.65rem;
  margin-top: 1rem;
}

.attention-card {
  display: flex;
  min-height: 72px;
  align-items: center;
  gap: 0.75rem;
  padding: 0.85rem 1rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface);
}

.attention-card__value {
  min-width: 2.25rem;
  color: var(--brand-700);
  font-size: 1.55rem;
  font-weight: 800;
  font-variant-numeric: tabular-nums;
}

.attention-card__label {
  color: var(--text-soft);
  font-size: 0.82rem;
  font-weight: 700;
  line-height: 1.35;
}

@media (max-width: 620px) {
  .admin-attention {
    grid-template-columns: 1fr;
  }
}

.dash-list {
  margin-top: 1.35rem;
}

.dash-list__title {
  margin: 0 0 0.5rem;
  color: var(--muted);
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.09em;
  text-transform: uppercase;
}

.dash-list ul {
  margin: 0;
  padding: 0;
  list-style: none;
}

.dash-list li {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.6rem;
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
}

.dash-list__meta {
  color: var(--muted);
  font-size: var(--text-xs);
}

.dash-list__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.dash-list__link {
  color: var(--brand-700);
  font-size: var(--text-xs);
  font-weight: 700;
}

.dash-list__link:hover {
  color: var(--brand);
}

.dash-empty {
  margin: 1rem 0 0;
  padding: 0.9rem 1rem;
  border: 1px dashed var(--border-strong);
  border-radius: var(--radius-lg);
  color: var(--muted);
  font-size: var(--text-sm);
}

@media (max-width: 640px) {
  .dash-head {
    align-items: flex-start;
  }

  .dash-head__actions {
    width: 100%;
  }

  .dash-head__actions :deep(.btn) {
    flex: 1 1 auto;
  }

  .dash-list__actions {
    width: 100%;
  }
}
</style>
