<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { formatDateTime } from '@/utils/format'
import { canUseScanner as isScannerAvailable } from '@/utils/staffScanner'
import CheckInView from '@/views/checkin/CheckInView.vue'

const dashboard = ref(null)
const events = ref([])
const loading = ref(false)
const error = ref(null)
const selectedEventId = ref(null)
const selectedEvent = ref(null)
const now = ref(Date.now())

let clockTimer = null

async function load() {
  loading.value = true
  error.value = null

  try {
    const [dashboardResponse, eventResponse] = await Promise.all([
      api.get('/staff/dashboard'),
      api.get('/staff/events'),
    ])
    dashboard.value = dashboardResponse.data.data
    events.value = eventResponse.data.data ?? []
  } catch (requestError) {
    error.value =
      requestError.response?.data?.message ??
      'Halaman penugasan Staff belum dapat dimuat.'
  } finally {
    loading.value = false
  }
}

function openScanner(event) {
  if (!canUseScanner(event)) return

  selectedEvent.value = event
  selectedEventId.value = event.id
}

function closeScanner() {
  selectedEventId.value = null
  selectedEvent.value = null
}

function canUseScanner(event) {
  return isScannerAvailable(event, now.value)
}

onMounted(() => {
  load()
  clockTimer = window.setInterval(() => {
    now.value = Date.now()
  }, 1_000)
})

onBeforeUnmount(() => {
  window.clearInterval(clockTimer)
})
</script>

<template>
  <section class="staff-organization" aria-labelledby="staff-organization-title">
    <header class="staff-head">
      <div>
        <p class="eyebrow">Organisasi Staff</p>
        <h1 id="staff-organization-title">Pusat penugasan event</h1>
        <p>Kelola tugas check-in hanya untuk event yang ditugaskan dan diterima.</p>
      </div>
      <AppButton :to="{ name: 'staff-invitations' }" variant="secondary" size="sm">
        Undangan Staff
      </AppButton>
    </header>

    <AppAlert v-if="error" variant="error" title="Data penugasan belum dapat dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <div v-if="loading" class="staff-loading" aria-label="Memuat penugasan">
      <AppSkeleton v-for="item in 4" :key="item" height="96px" radius="14px" />
    </div>

    <template v-else>
      <div class="staff-stats">
        <article>
          <span>{{ dashboard?.assigned_events_count ?? events.length }}</span>
          <p>Event ditugaskan</p>
        </article>
        <article>
          <span>{{ dashboard?.check_ins_count ?? 0 }}</span>
          <p>Check-in tercatat</p>
        </article>
      </div>

      <section class="staff-panel" aria-labelledby="assigned-events-title">
        <header class="staff-panel__head">
          <div>
            <p class="eyebrow">Penugasan aktif</p>
            <h2 id="assigned-events-title">Event ditugaskan</h2>
          </div>
        </header>

        <ul v-if="events.length" class="assigned-event-list">
          <li v-for="event in events" :key="event.id">
            <div class="assigned-event-main">
              <strong>{{ event.title }}</strong>
              <p>{{ event.organization_name }} · {{ event.location }}</p>
              <p>{{ formatDateTime(event.event_start) }} — {{ formatDateTime(event.event_end) }}</p>
            </div>
            <span class="assignment-status">Assignment diterima dan aktif</span>
            <AppButton
              size="sm"
              :variant="selectedEventId === event.id ? 'primary' : 'secondary'"
              :disabled="!canUseScanner(event)"
              @click="openScanner(event)"
            >
              {{ canUseScanner(event) ? 'Scan QR Peserta' : 'Scanner belum tersedia' }}
            </AppButton>
          </li>
        </ul>

        <AppEmptyState
          v-else
          title="Belum ada event ditugaskan"
          description="Event aktif yang ditugaskan CIO dan telah Anda terima akan tampil di sini."
        />
      </section>

      <section
        v-if="selectedEvent"
        class="staff-scanner-panel"
        aria-labelledby="staff-scanner-title"
      >
        <header class="staff-scanner-panel__head">
          <div>
            <p class="eyebrow">Pemindai QR Peserta</p>
            <h2 id="staff-scanner-title">{{ selectedEvent.title }}</h2>
            <p>{{ selectedEvent.organization_name }} · {{ selectedEvent.location }}</p>
          </div>
          <AppButton type="button" variant="secondary" size="sm" @click="closeScanner">
            Tutup Scanner
          </AppButton>
        </header>

        <CheckInView :initial-event-id="selectedEventId" />
      </section>
    </template>
  </section>
</template>

<style scoped>
.staff-organization { display:grid; gap:1.25rem; width:min(100% - 2rem,72rem); margin:0 auto; padding:clamp(1.5rem,4vw,2.5rem) 0; }
.staff-head { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; }
.staff-head h1 { margin:.2rem 0 0; font-size:clamp(1.7rem,3.4vw,2.25rem); }
.staff-head p:last-child { margin:.45rem 0 0; color:var(--muted); }
.staff-loading { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.75rem; }
.staff-stats { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.75rem; }
.staff-stats article { display:grid; gap:.25rem; min-height:100px; align-content:center; padding:1rem; border:1px solid var(--border); border-radius:var(--radius-lg); background:var(--surface); }
.staff-stats span { color:var(--brand-700); font-size:1.8rem; font-weight:800; }
.staff-stats p { margin:0; color:var(--muted); font-size:.82rem; font-weight:600; }
.staff-panel { border:1px solid var(--border); border-radius:var(--radius-lg); background:var(--surface); overflow:hidden; }
.staff-panel__head { display:flex; align-items:center; justify-content:space-between; padding:1rem; border-bottom:1px solid var(--border); }
.staff-panel__head h2 { margin:.15rem 0 0; }
.invitation-card,.assigned-event-list li { display:grid; grid-template-columns:minmax(0,1fr) auto auto; align-items:center; gap:1rem; padding:1rem; border-bottom:1px solid var(--border); }
.invitation-card:last-child,.assigned-event-list li:last-child { border-bottom:0; }
.invitation-card p,.assigned-event-main p { margin:.25rem 0 0; color:var(--muted); font-size:.78rem; }
.invitation-actions { display:grid; grid-template-columns:auto minmax(10rem,1fr) auto; align-items:center; gap:.5rem; }
.invitation-actions input { min-height:44px; width:100%; padding:.55rem .65rem; border:1px solid var(--border); border-radius:var(--radius-md); }
.assigned-event-list { margin:0; padding:0; list-style:none; }
.assigned-event-main strong { font-size:.95rem; }
.assignment-status { color:var(--ok); font-size:.78rem; font-weight:700; }
.staff-scanner-panel {
  overflow: hidden;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface);
}
.staff-scanner-panel__head {
  display:flex;
  align-items:flex-start;
  justify-content:space-between;
  gap:1rem;
  padding:1rem;
  border-bottom:1px solid var(--border);
}
.staff-scanner-panel__head h2 { margin:.15rem 0 0; }
.staff-scanner-panel__head p:last-child { margin:.25rem 0 0; color:var(--muted); font-size:.78rem; }
.staff-scanner-panel :deep(.checkin-page) {
  max-width: none;
  padding: 1rem;
}
.staff-scanner-panel :deep(.page-intro) {
  display:none;
}
@media (max-width:760px) {
  .staff-head { align-items:flex-start; flex-direction:column; }
  .staff-loading,.staff-stats { grid-template-columns:1fr; }
  .invitation-card,.assigned-event-list li { grid-template-columns:minmax(0,1fr); }
  .invitation-actions { grid-template-columns:1fr; }
}
</style>
