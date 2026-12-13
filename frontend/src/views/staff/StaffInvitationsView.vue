<script setup>
import { onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { formatDateTime } from '@/utils/format'

const auth = useAuthStore()
const invitations = ref([])
const events = ref([])
const loading = ref(false)
const busyId = ref(null)
const error = ref(null)
const feedback = ref(null)
const rejectionReasons = reactive({})

const statusLabels = {
  PENDING: 'Menunggu jawaban',
  ACCEPTED: 'Diterima',
  REJECTED: 'Ditolak',
  REVOKED: 'Dicabut',
  EXPIRED: 'Kedaluwarsa',
}

const statusTones = {
  PENDING: 'amber',
  ACCEPTED: 'green',
  REJECTED: 'red',
  REVOKED: 'neutral',
  EXPIRED: 'neutral',
}

async function load() {
  loading.value = true
  error.value = null

  try {
    const [invitationResponse, eventResponse] = await Promise.all([
      api.get('/staff-invitations/mine'),
      api.get('/staff/events'),
    ])
    invitations.value = invitationResponse.data.data ?? []
    events.value = eventResponse.data.data ?? []
    await auth.fetchUser()
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Gagal memuat undangan Staff.'
  } finally {
    loading.value = false
  }
}

async function respond(invitation, accept) {
  busyId.value = invitation.id
  error.value = null
  feedback.value = null

  try {
    const action = accept ? 'accept' : 'reject'
    const payload = accept ? {} : { reason: rejectionReasons[invitation.id] || null }
    await api.post(`/staff-invitations/${invitation.id}/${action}`, payload)
    feedback.value = accept
      ? `Undangan untuk “${invitation.event.title}” diterima.`
      : `Undangan untuk “${invitation.event.title}” ditolak.`
    await load()
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Gagal memperbarui undangan.'
  } finally {
    busyId.value = null
  }
}

onMounted(load)
</script>

<template>
  <section class="staff-page" aria-labelledby="staff-page-title">
    <header class="page-head">
      <div>
        <p class="eyebrow">Penugasan event</p>
        <h1 id="staff-page-title" class="page-head__title">Undangan Staff</h1>
        <p class="page-head__lead">
          Terima undangan untuk mengaktifkan akses Staff pada event terkait.
        </p>
      </div>
      <AppButton :to="{ name: 'dashboard' }" variant="secondary" size="sm">Dashboard</AppButton>
    </header>

    <div v-if="loading" class="staff-skeleton" aria-hidden="true">
      <AppSkeleton v-for="n in 3" :key="n" height="9rem" radius="var(--radius-xl)" />
    </div>

    <AppAlert v-else-if="error && !invitations.length" variant="error" title="Data belum bisa dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <AppAlert v-if="feedback" variant="success">{{ feedback }}</AppAlert>
    <AppAlert v-if="error && invitations.length" variant="error">{{ error }}</AppAlert>

    <section v-if="!loading" class="staff-section" aria-labelledby="invitations-title">
      <div class="section-head">
        <div>
          <h2 id="invitations-title">Undangan dan histori</h2>
          <p>Setiap undangan baru memulai siklus bernomor tersendiri.</p>
        </div>
        <AppButton size="sm" variant="secondary" @click="load">Muat ulang</AppButton>
      </div>

      <ul v-if="invitations.length" class="invitation-list">
        <li v-for="invitation in invitations" :key="invitation.id">
          <div class="invitation-main">
            <div class="invitation-heading">
              <h3>{{ invitation.event.title }}</h3>
              <AppBadge :tone="statusTones[invitation.status] ?? 'neutral'" size="sm" dot>
                {{ statusLabels[invitation.status] ?? invitation.status }}
              </AppBadge>
            </div>
            <p class="invitation-meta">
              {{ invitation.event.organization_name }} · Undangan #{{ invitation.invitation_number }}
            </p>
            <p class="invitation-meta">
              Diundang oleh {{ invitation.invited_by?.name ?? 'CIO organisasi' }}
              <template v-if="invitation.status === 'PENDING'">
                · berlaku sampai {{ formatDateTime(invitation.expires_at) }}
              </template>
              <template v-else-if="invitation.responded_at">
                · diperbarui {{ formatDateTime(invitation.responded_at) }}
              </template>
            </p>
            <p v-if="invitation.response_reason" class="invitation-reason">
              {{ invitation.response_reason }}
            </p>

            <div v-if="invitation.status === 'PENDING'" class="invitation-actions">
              <AppButton
                size="sm"
                :loading="busyId === invitation.id"
                :disabled="busyId !== null && busyId !== invitation.id"
                @click="respond(invitation, true)"
              >
                Terima
              </AppButton>
              <input
                v-model="rejectionReasons[invitation.id]"
                class="reason-input"
                aria-label="Alasan menolak undangan (opsional)"
                placeholder="Alasan penolakan (opsional)"
                maxlength="1000"
              />
              <AppButton
                size="sm"
                variant="secondary"
                :loading="busyId === invitation.id"
                :disabled="busyId !== null && busyId !== invitation.id"
                @click="respond(invitation, false)"
              >
                Tolak
              </AppButton>
            </div>
          </div>
        </li>
      </ul>

      <AppEmptyState
        v-else
        title="Belum ada undangan"
        description="Undangan Staff yang dikirim CIO akan muncul di halaman ini."
      />
    </section>

    <section v-if="!loading && events.length" class="staff-section" aria-labelledby="assigned-events-title">
      <div class="section-head">
        <div>
          <h2 id="assigned-events-title">Event yang ditugaskan</h2>
          <p>Akses hanya tersedia selama penugasan Staff tetap aktif.</p>
        </div>
      </div>

      <ul class="event-list">
        <li v-for="event in events" :key="event.id">
          <div>
            <h3>{{ event.title }}</h3>
            <p>{{ event.organization_name }} · {{ formatDateTime(event.event_start) }}</p>
          </div>
          <div class="event-actions">
            <RouterLink :to="{ name: 'event-report', params: { id: event.id } }">
              Laporan
            </RouterLink>
            <RouterLink :to="{ name: 'check-in' }">Check-in</RouterLink>
          </div>
        </li>
      </ul>
    </section>
  </section>
</template>

<style scoped>
.staff-page {
  width: 100%;
  max-width: var(--container-narrow);
  margin: 0 auto;
}

.page-head,
.section-head,
.invitation-heading,
.invitation-actions,
.event-list li,
.event-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.page-head {
  align-items: flex-end;
  margin-bottom: 1.5rem;
}

.page-head__title {
  margin: 0;
  font-size: clamp(1.75rem, 3.4vw, 2.35rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
}

.page-head__lead,
.section-head p,
.invitation-meta,
.event-list p {
  margin: 0.35rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
}

.staff-skeleton {
  display: grid;
  gap: 1rem;
}

.staff-section {
  margin-top: 1rem;
  padding: clamp(1.25rem, 3vw, 1.75rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.section-head {
  margin-bottom: 1rem;
}

.section-head h2,
.invitation-heading h3,
.event-list h3 {
  margin: 0;
  font-size: var(--text-lg);
}

.invitation-list,
.event-list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.invitation-list li,
.event-list li {
  padding: 1rem 0;
  border-top: 1px solid var(--border);
}

.invitation-list li:first-child,
.event-list li:first-child {
  border-top: 0;
}

.invitation-heading {
  justify-content: flex-start;
}

.invitation-heading h3,
.event-list h3 {
  font-size: var(--text-base);
  font-weight: 700;
}

.invitation-reason {
  margin: 0.6rem 0 0;
  color: var(--text-soft);
  font-size: var(--text-sm);
}

.invitation-actions {
  justify-content: flex-start;
  margin-top: 0.9rem;
}

.reason-input {
  flex: 1 1 15rem;
  min-height: 40px;
  padding: 0.5rem 0.65rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  color: var(--text);
  font: inherit;
  font-size: var(--text-sm);
}

.event-actions {
  justify-content: flex-start;
}

.event-actions a {
  color: var(--brand-700);
  font-size: var(--text-sm);
  font-weight: 700;
}
</style>
