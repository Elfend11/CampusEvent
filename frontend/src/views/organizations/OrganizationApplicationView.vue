<script setup>
import { onMounted, reactive, ref } from 'vue'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'

const applications = ref([])
const loading = ref(false)
const submitting = ref(false)
const loadError = ref(null)
const submitError = ref(null)
const successMessage = ref(null)

const form = reactive({
  name: '',
  type: 'COMMUNITY',
  description: '',
  category: '',
  representative_name: '',
  representative_position: '',
  representative_email: '',
  representative_phone: '',
  institution: '',
  social_link: '',
})

function firstError(error) {
  const validationMessages = Object.values(error.response?.data?.errors ?? {}).flat()

  return validationMessages[0] ?? error.response?.data?.message ?? 'Permintaan belum dapat diproses.'
}

async function loadApplications() {
  loading.value = true
  loadError.value = null

  try {
    const { data } = await api.get('/organization-applications/mine')
    applications.value = data.data
  } catch (error) {
    loadError.value = firstError(error)
  } finally {
    loading.value = false
  }
}

async function submitApplication() {
  submitting.value = true
  submitError.value = null
  successMessage.value = null

  try {
    await api.post('/organization-applications', form)
    Object.assign(form, {
      name: '',
      type: 'COMMUNITY',
      description: '',
      category: '',
      representative_name: '',
      representative_position: '',
      representative_email: '',
      representative_phone: '',
      institution: '',
      social_link: '',
    })
    successMessage.value = 'Pengajuan tersimpan dan menunggu pemeriksaan Admin.'
    await loadApplications()
  } catch (error) {
    submitError.value = firstError(error)
  } finally {
    submitting.value = false
  }
}

function statusLabel(status) {
  return {
    PENDING: 'Menunggu pemeriksaan',
    APPROVED: 'Disetujui',
    REJECTED: 'Ditolak',
  }[status] ?? status
}

onMounted(loadApplications)
</script>

<template>
  <section class="organization-applications-page" aria-labelledby="application-page-title">
    <header class="page-heading">
      <p class="eyebrow">Organisasi</p>
      <h1 id="application-page-title">Pengajuan organisasi</h1>
      <p>Ajukan organisasi Formal atau Community. Anda tetap menjadi User biasa sampai Admin menyetujui pengajuan.</p>
    </header>

    <AppAlert v-if="successMessage" variant="success" title="Pengajuan berhasil dikirim">
      {{ successMessage }}
    </AppAlert>
    <AppAlert v-if="submitError" variant="error" title="Pengajuan belum terkirim">
      {{ submitError }}
    </AppAlert>

    <form class="application-form" @submit.prevent="submitApplication">
      <div class="form-grid">
        <label class="field">
          <span>Jenis organisasi</span>
          <select v-model="form.type" required>
            <option value="FORMAL">Formal</option>
            <option value="COMMUNITY">Community</option>
          </select>
        </label>

        <label class="field">
          <span>Nama organisasi/komunitas</span>
          <input v-model.trim="form.name" maxlength="255" required />
        </label>

        <label class="field">
          <span>Bidang/kategori</span>
          <input v-model.trim="form.category" maxlength="120" required />
        </label>

        <label class="field">
          <span>Asal institusi <small>{{ form.type === 'FORMAL' ? '(wajib)' : '(opsional)' }}</small></span>
          <input
            v-model.trim="form.institution"
            maxlength="255"
            :required="form.type === 'FORMAL'"
          />
        </label>

        <label class="field field--wide">
          <span>Deskripsi</span>
          <textarea v-model.trim="form.description" maxlength="10000" rows="4" required></textarea>
        </label>

        <label class="field">
          <span>Nama pemohon/perwakilan</span>
          <input v-model.trim="form.representative_name" maxlength="255" required />
        </label>

        <label class="field">
          <span>Jabatan pemohon</span>
          <input v-model.trim="form.representative_position" maxlength="255" required />
        </label>

        <label class="field">
          <span>Email kontak</span>
          <input v-model.trim="form.representative_email" type="email" maxlength="255" />
        </label>

        <label class="field">
          <span>Telepon/kontak</span>
          <input v-model.trim="form.representative_phone" type="tel" maxlength="50" />
        </label>

        <label class="field field--wide">
          <span>Tautan media sosial <small>(opsional)</small></span>
          <input v-model.trim="form.social_link" type="url" maxlength="2048" placeholder="https://" />
        </label>
      </div>

      <p class="form-hint">Isi minimal satu kontak: email atau telepon. Dokumen pendukung tidak diwajibkan.</p>
      <AppButton type="submit" :loading="submitting" :disabled="submitting">
        Kirim pengajuan
      </AppButton>
    </form>

    <section class="application-history" aria-labelledby="application-history-title">
      <div class="section-heading">
        <div>
          <p class="eyebrow">Riwayat</p>
          <h2 id="application-history-title">Pengajuan saya</h2>
        </div>
        <AppButton size="sm" variant="secondary" :disabled="loading" @click="loadApplications">
          Muat ulang
        </AppButton>
      </div>

      <div v-if="loading" class="application-loading" role="status" aria-label="Memuat pengajuan">
        <AppSkeleton v-for="item in 2" :key="item" height="88px" radius="12px" />
      </div>

      <AppAlert v-else-if="loadError" variant="error" title="Riwayat belum dapat dimuat">
        {{ loadError }}
      </AppAlert>

      <ul v-else-if="applications.length" class="application-list">
        <li v-for="application in applications" :key="application.id" class="application-card">
          <div class="application-card__heading">
            <div>
              <span class="application-type">{{ application.type === 'FORMAL' ? 'Formal' : 'Community' }}</span>
              <h3>{{ application.name }}</h3>
            </div>
            <span class="application-status" :class="`application-status--${application.status.toLowerCase()}`">
              {{ statusLabel(application.status) }}
            </span>
          </div>
          <p class="application-card__meta">{{ application.category }} · {{ application.created_at }}</p>
          <p v-if="application.decision_reason" class="decision-reason">
            Alasan keputusan: {{ application.decision_reason }}
          </p>
        </li>
      </ul>

      <AppEmptyState
        v-else
        title="Belum ada pengajuan"
        description="Pengajuan yang Anda kirim akan tampil di sini beserta status dan alasan keputusan."
      />
    </section>
  </section>
</template>

<style scoped>
.organization-applications-page {
  display: grid;
  gap: 1.5rem;
}

.page-heading {
  max-width: 48rem;
}

.page-heading h1,
.section-heading h2 {
  margin: 0;
  font-size: clamp(1.7rem, 3.4vw, 2.3rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.12;
}

.page-heading > p:last-child {
  margin: 0.5rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.6;
}

.application-form,
.application-history {
  display: grid;
  gap: 1.1rem;
  padding: clamp(1.1rem, 3vw, 1.6rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}

.field {
  display: grid;
  min-width: 0;
  gap: 0.35rem;
  color: var(--text-soft);
  font-size: var(--text-sm);
  font-weight: 600;
}

.field small {
  color: var(--muted);
  font-weight: 400;
}

.field--wide {
  grid-column: 1 / -1;
}

.field input,
.field select,
.field textarea {
  width: 100%;
  min-height: 46px;
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: var(--text-sm);
}

.field textarea {
  resize: vertical;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
  border-color: var(--brand-300);
  box-shadow: 0 0 0 4px rgb(20 184 166 / 12%);
  outline: none;
}

.form-hint {
  margin: 0;
  color: var(--muted);
  font-size: var(--text-xs);
}

.section-heading,
.application-card__heading {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.section-heading h2 {
  font-size: var(--text-xl);
}

.application-loading,
.application-list {
  display: grid;
  gap: 0.75rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.application-card {
  display: grid;
  gap: 0.5rem;
  padding: 1rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
}

.application-card h3 {
  margin: 0.2rem 0 0;
  font-size: var(--text-base);
}

.application-type,
.application-card__meta {
  color: var(--muted);
  font-size: var(--text-xs);
}

.application-card__meta,
.decision-reason {
  margin: 0;
}

.decision-reason {
  color: var(--text-soft);
  font-size: var(--text-sm);
}

.application-status {
  padding: 0.3rem 0.6rem;
  border-radius: var(--radius-full);
  font-size: var(--text-xs);
  font-weight: 700;
}

.application-status--pending {
  background: var(--warn-bg);
  color: var(--warn);
}

.application-status--approved {
  background: var(--ok-bg);
  color: var(--ok);
}

.application-status--rejected {
  background: var(--error-bg);
  color: var(--error);
}

@media (max-width: 620px) {
  .form-grid {
    grid-template-columns: 1fr;
  }

  .field--wide {
    grid-column: auto;
  }
}
</style>
