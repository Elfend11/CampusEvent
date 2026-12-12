<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { categoryOptions } from '@/utils/categories'
import { formatDateTime, toDateTimeLocal, witaDateTimeToUtcIso } from '@/utils/format'

const route = useRoute()
const router = useRouter()

const isEdit = computed(() => Boolean(route.params.id))

const organizations = ref([])
const staffAssignments = ref([])
const staffEmail = ref('')
const staffError = ref(null)
const staffFeedback = ref(null)
const staffSaving = ref(false)

const form = reactive({
  organization_id: '',
  title: '',
  description: '',
  location: '',
  category: 'Seminar',
  registration_start: '',
  registration_end: '',
  event_start: '',
  event_end: '',
  capacity: 100,
  ticket_price: 0,
})

const loading = ref(false)
const saving = ref(false)
const error = ref(null)
const scheduleFields = [
  'registration_start',
  'registration_end',
  'event_start',
  'event_end',
]

const categoryChoices = computed(() => {
  const base = categoryOptions()
  const current = String(form.category ?? '').trim()

  if (!current || base.some((option) => option.value === current)) {
    return base
  }

  return [...base, { value: current, label: `${current} (nilai saat ini)` }]
})

const hasDemoMarker = computed(() => /\[DEMO:[^\]]*\]/i.test(form.description ?? ''))

async function loadOrganizations() {
  const { data } = await api.get('/organizations')
  organizations.value = data.data

  if (!isEdit.value && data.data.length === 1) {
    form.organization_id = data.data[0].id
  }
}

async function loadEvent() {
  const { data } = await api.get(`/events/${route.params.id}`)
  const event = data.data

  form.organization_id = event.organization_id
  form.title = event.title
  form.description = event.description
  form.location = event.location
  form.category = event.category
  form.registration_start = toDateTimeLocal(event.registration_start)
  form.registration_end = toDateTimeLocal(event.registration_end)
  form.event_start = toDateTimeLocal(event.event_start)
  form.event_end = toDateTimeLocal(event.event_end)
  form.capacity = event.capacity
  form.ticket_price = event.ticket_price
}

async function loadStaff() {
  const { data } = await api.get(`/events/${route.params.id}/staff`)
  staffAssignments.value = data.data
}

async function load() {
  loading.value = true
  error.value = null

  try {
    await loadOrganizations()

    if (isEdit.value) {
      await Promise.all([loadEvent(), loadStaff()])
    }
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Gagal memuat data event.'
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  error.value = null

  const payload = { ...form, capacity: Number(form.capacity), ticket_price: Number(form.ticket_price) }
  for (const field of scheduleFields) {
    payload[field] = witaDateTimeToUtcIso(payload[field])
  }

  try {
    if (isEdit.value) {
      delete payload.organization_id
      await api.put(`/events/${route.params.id}`, payload)
      await router.push('/manage/events')
    } else {
      payload.organization_id = Number(payload.organization_id)
      await api.post('/events', payload)
      await router.push('/manage/events')
    }
  } catch (err) {
    error.value =
      Object.values(err.response?.data?.errors ?? {}).flat()[0] ??
      err.response?.data?.message ??
      'Gagal menyimpan event.'
  } finally {
    saving.value = false
  }
}

async function inviteStaff() {
  staffError.value = null
  staffFeedback.value = null
  staffSaving.value = true
  try {
    await api.post(`/events/${route.params.id}/staff-invitations`, {
      candidate_email: staffEmail.value.trim(),
    })
    staffEmail.value = ''
    staffFeedback.value = 'Undangan Staff berhasil dikirim.'
    await loadStaff()
  } catch (err) {
    staffError.value =
      err.response?.data?.message ??
      Object.values(err.response?.data?.errors ?? {}).flat()[0] ??
      'Gagal mengirim undangan Staff.'
  } finally {
    staffSaving.value = false
  }
}

async function resendInvitation(assignment) {
  staffError.value = null
  staffFeedback.value = null

  try {
    await api.post(
      `/events/${route.params.id}/staff-assignments/${assignment.id}/resend`,
    )
    staffFeedback.value = `Undangan baru berhasil dikirim kepada ${assignment.user.name}.`
    await loadStaff()
  } catch (err) {
    staffError.value = err.response?.data?.message ?? 'Gagal mengirim ulang undangan.'
  }
}

async function revokeStaff(assignment) {
  staffError.value = null
  staffFeedback.value = null

  try {
    await api.delete(
      `/events/${route.params.id}/staff-assignments/${assignment.id}`,
    )
    staffFeedback.value = `Penugasan ${assignment.user.name} telah dicabut.`
    await loadStaff()
  } catch (err) {
    staffError.value = err.response?.data?.message ?? 'Gagal mencabut penugasan Staff.'
  }
}

function staffStatusLabel(status) {
  return {
    PENDING: 'Menunggu jawaban',
    ACCEPTED: 'Aktif',
    REJECTED: 'Ditolak',
    REVOKED: 'Dicabut',
    EXPIRED: 'Kedaluwarsa',
  }[status] ?? status
}

onMounted(load)
</script>

<template>
  <section class="form-page" aria-labelledby="form-title">
    <RouterLink :to="{ name: 'manage-events' }" class="back-link">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M19 12H5M11 18l-6-6 6-6" />
      </svg>
      Kelola event
    </RouterLink>

    <header class="page-intro">
      <p class="eyebrow">Manajemen</p>
      <h1 id="form-title" class="page-intro__title">
        {{ isEdit ? 'Edit event' : 'Tambah event' }}
      </h1>
      <p class="page-intro__lead">
        {{ isEdit
          ? 'Perbarui informasi event, jadwal, kapasitas, dan penugasan Staff.'
          : 'Lengkapi informasi event sebelum dipublikasikan ke mahasiswa.' }}
      </p>
    </header>

    <div v-if="loading" class="form-skeleton" aria-hidden="true">
      <div class="form-skeleton__grid">
        <AppSkeleton v-for="n in 8" :key="n" height="3.5rem" radius="var(--radius-sm)" />
      </div>
      <AppSkeleton height="7rem" radius="var(--radius-sm)" />
    </div>

    <AppAlert
      v-else-if="error && !isEdit"
      variant="error"
      title="Form belum bisa dimuat"
      class="form-alert"
    >
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <form v-else class="event-form" @submit.prevent="save">
      <section class="form-section" aria-labelledby="info-title">
        <div class="form-section__head">
          <h2 id="info-title" class="form-section__title">Informasi event</h2>
          <p class="form-section__sub">Data utama yang dilihat mahasiswa di halaman event.</p>
        </div>

        <div class="form-grid">
          <div class="field">
            <label for="organization">Organisasi</label>
            <select
              id="organization"
              v-model="form.organization_id"
              :disabled="isEdit || organizations.length === 1"
              required
            >
              <option value="" disabled>Pilih organisasi</option>
              <option v-for="organization in organizations" :key="organization.id" :value="organization.id">
                {{ organization.name }}
              </option>
            </select>
            <span v-if="isEdit" class="field__hint">Organisasi tidak dapat diubah saat mengedit event.</span>
          </div>

          <div class="field">
            <label for="title">Nama event</label>
            <input id="title" v-model.trim="form.title" required />
          </div>

          <div class="field">
            <label for="location">Lokasi</label>
            <input id="location" v-model.trim="form.location" required />
          </div>

          <div class="field">
            <label for="category">Kategori</label>
            <select id="category" v-model="form.category">
              <option v-for="option in categoryChoices" :key="option.value" :value="option.value">
                {{ option.label }}
              </option>
            </select>
          </div>
        </div>
      </section>

      <section class="form-section" aria-labelledby="schedule-title">
        <div class="form-section__head">
          <h2 id="schedule-title" class="form-section__title">Jadwal</h2>
          <p class="form-section__sub">Pastikan periode pendaftaran dan waktu event tidak bertabrakan.</p>
        </div>

        <div class="form-grid">
          <div class="field">
            <label for="registration-start">Mulai pendaftaran</label>
            <input id="registration-start" v-model="form.registration_start" type="datetime-local" required />
          </div>

          <div class="field">
            <label for="registration-end">Selesai pendaftaran</label>
            <input id="registration-end" v-model="form.registration_end" type="datetime-local" required />
          </div>

          <div class="field">
            <label for="event-start">Mulai event</label>
            <input id="event-start" v-model="form.event_start" type="datetime-local" required />
          </div>

          <div class="field">
            <label for="event-end">Selesai event</label>
            <input id="event-end" v-model="form.event_end" type="datetime-local" required />
          </div>
        </div>
      </section>

      <section class="form-section" aria-labelledby="capacity-title">
        <div class="form-section__head">
          <h2 id="capacity-title" class="form-section__title">Kapasitas dan harga</h2>
          <p class="form-section__sub">Kuota menentukan jumlah tiket yang dapat diterbitkan.</p>
        </div>

        <div class="form-grid">
          <div class="field">
            <label for="capacity">Kapasitas</label>
            <input id="capacity" v-model.number="form.capacity" type="number" min="1" required />
          </div>

          <div class="field">
            <label for="price">Harga tiket</label>
            <input id="price" v-model.number="form.ticket_price" type="number" min="0" step="500" required />
            <span class="field__hint">Isi 0 untuk event gratis.</span>
          </div>
        </div>

        <div class="field">
          <label for="description">Deskripsi</label>
          <textarea id="description" v-model.trim="form.description" rows="6" required></textarea>
          <span v-if="hasDemoMarker" class="field__hint">
            Deskripsi ini memuat penanda data demo. Penanda disimpan apa adanya dan
            tidak ditampilkan di halaman publik.
          </span>
        </div>
      </section>

      <AppAlert v-if="error" variant="error" title="Event belum tersimpan">
        {{ error }}
      </AppAlert>

      <div class="form-actions">
        <AppButton type="submit" :loading="saving">
          {{ saving ? 'Menyimpan…' : 'Simpan event' }}
        </AppButton>
        <AppButton :to="{ name: 'manage-events' }" variant="secondary">Batal</AppButton>
      </div>
    </form>

    <section v-if="isEdit && !loading" class="form-section form-section--staff" aria-labelledby="staff-title">
      <div class="form-section__head">
        <h2 id="staff-title" class="form-section__title">Staff event</h2>
        <p class="form-section__sub">
          Undang akun terdaftar. Penugasan aktif hanya setelah calon Staff menerima undangan.
        </p>
      </div>

      <form class="staff-invite-form" @submit.prevent="inviteStaff">
        <div class="field">
          <label for="staff-email">Email akun</label>
          <input
            id="staff-email"
            v-model.trim="staffEmail"
            type="email"
            autocomplete="email"
            required
            placeholder="nama@contoh.ac.id"
          />
        </div>
        <AppButton type="submit" variant="secondary" :loading="staffSaving">
          Kirim undangan
        </AppButton>
      </form>

      <AppAlert v-if="staffFeedback" variant="success" class="staff-alert">
        {{ staffFeedback }}
      </AppAlert>
      <AppAlert v-if="staffError" variant="error" class="staff-alert">
        {{ staffError }}
      </AppAlert>

      <ul v-if="staffAssignments.length" class="staff-list">
        <li v-for="assignment in staffAssignments" :key="assignment.id">
          <div class="staff-list__main">
            <strong>{{ assignment.user.name }}</strong>
            <span class="staff-list__email">{{ assignment.user.email }}</span>
            <span class="staff-list__meta">
              {{ staffStatusLabel(assignment.status) }}
              <template v-if="assignment.latest_invitation">
                · Undangan #{{ assignment.latest_invitation.invitation_number }}
                · berlaku sampai {{ formatDateTime(assignment.latest_invitation.expires_at) }}
              </template>
            </span>
            <span
              v-if="assignment.latest_invitation?.response_reason"
              class="staff-list__meta"
            >
              Alasan: {{ assignment.latest_invitation.response_reason }}
            </span>
            <ul v-if="assignment.history.length" class="staff-history">
              <li v-for="entry in assignment.history" :key="entry.id">
                {{ entry.action }} · {{ formatDateTime(entry.occurred_at) }}
                <template v-if="entry.actor"> · {{ entry.actor.name }}</template>
                <template v-if="entry.reason"> — {{ entry.reason }}</template>
              </li>
            </ul>
          </div>
          <div class="staff-list__actions">
            <AppButton
              v-if="['REJECTED', 'REVOKED', 'EXPIRED'].includes(assignment.status)"
              type="button"
              size="sm"
              variant="secondary"
              @click="resendInvitation(assignment)"
            >
              Undang ulang
            </AppButton>
            <AppButton
              v-if="['PENDING', 'ACCEPTED'].includes(assignment.status)"
              type="button"
              size="sm"
              variant="secondary"
              @click="revokeStaff(assignment)"
            >
              Cabut
            </AppButton>
          </div>
        </li>
      </ul>
      <p v-else class="staff-empty">Belum ada penugasan atau undangan Staff.</p>
    </section>
  </section>
</template>

<style scoped>
.form-page {
  width: 100%;
  max-width: var(--container-narrow);
  margin: 0 auto;
}

.back-link {
  display: inline-flex;
  min-height: 44px;
  align-items: center;
  gap: 0.4rem;
  margin-bottom: 0.75rem;
  color: var(--muted);
  font-size: var(--text-sm);
  font-weight: 600;
}

.back-link:hover {
  color: var(--brand-700);
}

.page-intro {
  margin-bottom: 1.5rem;
}

.page-intro__title {
  margin: 0;
  font-size: clamp(1.75rem, 3.4vw, 2.35rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.1;
}

.page-intro__lead {
  max-width: 42rem;
  margin: 0.45rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.65;
}

.form-skeleton {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  padding: 1.5rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
}

.form-skeleton__grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr));
  gap: 1rem;
}

.form-alert {
  margin-bottom: 1rem;
}

.event-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.form-section {
  padding: clamp(1.25rem, 3vw, 1.75rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.form-section--staff {
  margin-top: 1rem;
}

.form-section__head {
  margin-bottom: 1.1rem;
}

.form-section__title {
  margin: 0;
  font-size: var(--text-lg);
  font-weight: 700;
  letter-spacing: var(--tracking-tight);
}

.form-section__sub {
  margin: 0.3rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
}

.event-form :deep(.form-grid) {
  margin-bottom: 1rem;
}

.event-form :deep(.field) {
  min-width: 0;
}

.event-form :deep(.field label) {
  color: var(--text-soft);
  font-size: var(--text-xs);
  font-weight: 600;
}

.staff-invite-form :deep(.field label) {
  color: var(--text-soft);
  font-size: var(--text-xs);
  font-weight: 600;
}

.staff-invite-form :deep(.field input) {
  width: 100%;
  min-height: 44px;
  padding: 0.6rem 0.7rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: var(--text-sm);
}

.event-form :deep(.field input),
.event-form :deep(.field select),
.event-form :deep(.field textarea) {
  width: 100%;
  min-height: 44px;
  padding: 0.6rem 0.7rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: var(--text-sm);
  transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
}

.event-form :deep(.field textarea) {
  min-height: 8rem;
  resize: vertical;
}

.event-form :deep(.field input:focus),
.event-form :deep(.field select:focus),
.event-form :deep(.field textarea:focus) {
  border-color: var(--brand-300);
  outline: none;
  box-shadow: 0 0 0 4px rgb(20 184 166 / 12%);
}

.field__hint {
  color: var(--muted);
  font-size: 0.72rem;
  line-height: 1.5;
}

.form-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.staff-list {
  margin: 0 0 1rem;
  padding: 0;
  list-style: none;
}

.staff-list li {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.6rem;
  padding: 0.7rem 0;
  border-top: 1px solid var(--border);
}

.staff-list li:first-child {
  border-top: 0;
}

.staff-list__main {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.1rem;
}

.staff-list__email,
.staff-list__meta {
  color: var(--muted);
  font-size: var(--text-xs);
  overflow-wrap: anywhere;
}

.staff-history {
  margin: 0.35rem 0 0;
  padding-left: 1.15rem;
  color: var(--muted);
  font-size: var(--text-xs);
}

.staff-empty {
  margin: 0 0 1rem;
  padding: 0.9rem 1rem;
  border: 1px dashed var(--border-strong);
  border-radius: var(--radius-lg);
  color: var(--muted);
  font-size: var(--text-sm);
}

.staff-invite-form {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: 0.7rem;
  margin-bottom: 1rem;
}

.staff-invite-form .field {
  flex: 1 1 12rem;
}

.staff-alert {
  margin-top: 0.9rem;
}

.staff-list__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

@media (max-width: 520px) {
  .form-actions :deep(.btn) {
    flex: 1 1 auto;
  }

  .staff-invite-form :deep(.btn) {
    flex: 1 1 100%;
  }
}
</style>
