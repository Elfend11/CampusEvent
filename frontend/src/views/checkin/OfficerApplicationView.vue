<script setup>
import { computed, onMounted, ref } from 'vue'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/services/api'
import { formatDateTime } from '@/utils/format'

const organizations = ref([])
const applications = ref([])
const organizationId = ref('')
const loading = ref(false)
const submitting = ref(false)
const error = ref(null)
const success = ref(null)

const statusLabels = {
  PENDING: 'Menunggu verifikasi',
  APPROVED: 'Disetujui',
  REJECTED: 'Ditolak',
  DISABLED: 'Dinonaktifkan',
}

const statusTones = {
  PENDING: 'amber',
  APPROVED: 'green',
  REJECTED: 'red',
  DISABLED: 'neutral',
}

const eligibleOrganizations = computed(() => organizations.value.filter((organization) => {
  const existing = applications.value.find(
    (application) => application.organization?.id === organization.id,
  )

  return !existing || !['PENDING', 'APPROVED'].includes(existing.status)
}))

async function load() {
  loading.value = true
  error.value = null

  try {
    const [organizationResponse, applicationResponse] = await Promise.all([
      api.get('/check-in/officer-organizations'),
      api.get('/check-in/officer-applications/me'),
    ])

    organizations.value = organizationResponse.data.data
    applications.value = applicationResponse.data.data

    if (!eligibleOrganizations.value.some((organization) => String(organization.id) === organizationId.value)) {
      organizationId.value = eligibleOrganizations.value.length
        ? String(eligibleOrganizations.value[0].id)
        : ''
    }
  } catch (requestError) {
    error.value = requestError.response?.data?.message ?? 'Gagal memuat data pengajuan.'
  } finally {
    loading.value = false
  }
}

async function submit() {
  if (!organizationId.value) {
    return
  }

  submitting.value = true
  error.value = null
  success.value = null

  try {
    await api.post('/check-in/officer-applications', {
      organization_id: Number(organizationId.value),
    })
    success.value = 'Pengajuan terkirim. Hak check-in baru aktif setelah disetujui admin platform.'
    await load()
  } catch (requestError) {
    error.value = requestError.response?.data?.message ??
      Object.values(requestError.response?.data?.errors ?? {}).flat()[0] ??
      'Pengajuan tidak dapat dikirim.'
  } finally {
    submitting.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="application-page" aria-labelledby="application-title">
    <header class="page-intro">
      <p class="eyebrow">Perwakilan organisasi</p>
      <h1 id="application-title" class="page-intro__title">Pengajuan petugas check-in</h1>
      <p class="page-intro__lead">
        Anggota organisasi dapat mengajukan diri sebagai petugas. Pengajuan harus diverifikasi
        admin platform; pengajuan pending tidak memiliki akses scan.
      </p>
    </header>

    <AppAlert v-if="error" variant="error" title="Data pengajuan">
      {{ error }}
    </AppAlert>
    <AppAlert v-if="success" variant="success" title="Pengajuan terkirim">
      {{ success }}
    </AppAlert>

    <div class="application-grid">
      <section class="application-card" aria-labelledby="submit-title">
        <h2 id="submit-title">Ajukan untuk organisasi</h2>
        <p>Pengajuan tersedia untuk organisasi aktif tempat akunmu terdaftar sebagai anggota.</p>

        <form v-if="eligibleOrganizations.length" class="application-form" @submit.prevent="submit">
          <div class="field">
            <label for="application-organization">Organisasi</label>
            <select id="application-organization" v-model="organizationId" required :disabled="loading || submitting">
              <option value="" disabled>Pilih organisasi</option>
              <option
                v-for="organization in eligibleOrganizations"
                :key="organization.id"
                :value="String(organization.id)"
              >
                {{ organization.name }}
              </option>
            </select>
          </div>
          <AppButton type="submit" :loading="submitting" :disabled="loading || submitting">
            {{ submitting ? 'Mengirim…' : 'Kirim pengajuan' }}
          </AppButton>
        </form>

        <p v-else-if="loading" class="application-empty">Memuat organisasi…</p>
        <p v-else-if="organizations.length" class="application-empty">
          Semua organisasi yang kamu ikuti sudah memiliki pengajuan pending atau petugas aktif.
        </p>
        <p v-else class="application-empty">
          Akun ini belum menjadi anggota organisasi aktif. Minta pengelola organisasi menambahkan
          keanggotaan terlebih dahulu.
        </p>
      </section>

      <section class="application-card" aria-labelledby="history-title">
        <div class="application-card__head">
          <h2 id="history-title">Status pengajuan</h2>
          <button type="button" class="text-button" :disabled="loading" @click="load">
            Muat ulang
          </button>
        </div>

        <ul v-if="applications.length" class="application-list">
          <li v-for="application in applications" :key="application.id">
            <div class="application-list__main">
              <strong>{{ application.organization?.name ?? 'Organisasi' }}</strong>
              <span>Diajukan {{ formatDateTime(application.created_at) }}</span>
              <span v-if="application.review_note" class="application-list__note">
                Catatan: {{ application.review_note }}
              </span>
            </div>
            <AppBadge :tone="statusTones[application.status] ?? 'neutral'" size="sm">
              {{ statusLabels[application.status] ?? application.status }}
            </AppBadge>
          </li>
        </ul>
        <p v-else class="application-empty">Belum ada pengajuan petugas.</p>
      </section>
    </div>
  </section>
</template>

<style scoped>
.application-page {
  width: 100%;
  max-width: var(--container-narrow);
  margin: 0 auto;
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

.application-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
  margin-top: 1rem;
}

.application-card {
  min-width: 0;
  padding: clamp(1.1rem, 3vw, 1.5rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-xs);
}

.application-card h2 {
  margin: 0;
  font-size: var(--text-lg);
}

.application-card > p {
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.6;
}

.application-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.application-form {
  display: grid;
  gap: 1rem;
  margin-top: 1.25rem;
}

.application-form select {
  width: 100%;
  min-height: 2.8rem;
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--text);
  font: inherit;
}

.application-list {
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
  margin: 1rem 0 0;
  padding: 0;
  list-style: none;
}

.application-list li {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.8rem;
  padding-top: 0.8rem;
  border-top: 1px solid var(--border);
}

.application-list__main {
  display: grid;
  gap: 0.2rem;
  min-width: 0;
}

.application-list__main strong {
  overflow-wrap: anywhere;
}

.application-list__main span,
.application-empty {
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.55;
}

.application-list__note {
  overflow-wrap: anywhere;
}

.text-button {
  padding: 0.35rem 0;
  border: 0;
  background: transparent;
  color: var(--brand-700);
  font: inherit;
  font-size: var(--text-sm);
  font-weight: 650;
  cursor: pointer;
}

.text-button:disabled {
  opacity: 0.55;
  cursor: wait;
}

@media (max-width: 760px) {
  .application-grid {
    grid-template-columns: 1fr;
  }
}
</style>
