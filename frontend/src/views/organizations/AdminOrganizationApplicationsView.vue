<script setup>
import { onMounted, ref } from 'vue'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'

const applications = ref([])
const selected = ref(null)
const reason = ref('')
const loading = ref(false)
const detailLoading = ref(false)
const deciding = ref(false)
const error = ref(null)
const actionError = ref(null)
const successMessage = ref(null)

function firstError(responseError) {
  const validationMessages = Object.values(responseError.response?.data?.errors ?? {}).flat()

  return validationMessages[0] ?? responseError.response?.data?.message ?? 'Permintaan belum dapat diproses.'
}

async function loadQueue() {
  loading.value = true
  error.value = null

  try {
    const { data } = await api.get('/admin/organization-applications')
    applications.value = data.data
  } catch (responseError) {
    error.value = firstError(responseError)
  } finally {
    loading.value = false
  }
}

async function openApplication(application) {
  detailLoading.value = true
  actionError.value = null
  successMessage.value = null

  try {
    const { data } = await api.get(`/admin/organization-applications/${application.id}`)
    selected.value = data.data
    reason.value = ''
  } catch (responseError) {
    actionError.value = firstError(responseError)
  } finally {
    detailLoading.value = false
  }
}

async function decide(decision) {
  if (!selected.value) {
    return
  }

  deciding.value = true
  actionError.value = null
  successMessage.value = null

  try {
    const { data } = await api.post(
      `/admin/organization-applications/${selected.value.id}/${decision}`,
      { reason: reason.value },
    )
    selected.value = data.data
    reason.value = ''
    successMessage.value = decision === 'approve'
      ? 'Pengajuan disetujui dan organisasi dibuat dengan pemohon sebagai CIO pertama.'
      : 'Pengajuan ditolak dan alasan keputusan disimpan.'
    await loadQueue()
  } catch (responseError) {
    actionError.value = firstError(responseError)
  } finally {
    deciding.value = false
  }
}

onMounted(loadQueue)
</script>

<template>
  <section class="admin-applications-page" aria-labelledby="admin-applications-title">
    <header class="page-heading">
      <p class="eyebrow">Admin platform</p>
      <h1 id="admin-applications-title">Review pengajuan organisasi</h1>
      <p>Halaman ini hanya menampilkan metadata pengajuan yang diperlukan untuk keputusan, bukan data peserta atau transaksi.</p>
    </header>

    <AppAlert v-if="successMessage" variant="success" title="Keputusan tersimpan">
      {{ successMessage }}
    </AppAlert>

    <AppAlert v-if="error" variant="error" title="Antrean belum dapat dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="loadQueue">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <div class="review-layout">
      <section class="queue-panel" aria-labelledby="queue-title">
        <div class="section-heading">
          <div>
            <p class="eyebrow">Menunggu</p>
            <h2 id="queue-title">Antrean pengajuan</h2>
          </div>
          <AppButton size="sm" variant="secondary" :disabled="loading" @click="loadQueue">
            Muat ulang
          </AppButton>
        </div>

        <div v-if="loading" class="queue-list" role="status" aria-label="Memuat antrean">
          <AppSkeleton v-for="item in 3" :key="item" height="74px" radius="12px" />
        </div>

        <AppEmptyState
          v-else-if="!applications.length"
          title="Antrean kosong"
          description="Tidak ada pengajuan yang menunggu keputusan Admin."
        />

        <ul v-else class="queue-list">
          <li v-for="application in applications" :key="application.id">
            <button
              type="button"
              class="queue-item"
              :aria-current="selected?.id === application.id ? 'true' : undefined"
              @click="openApplication(application)"
            >
              <span class="queue-item__type">{{ application.type === 'FORMAL' ? 'Formal' : 'Community' }}</span>
              <strong>{{ application.name }}</strong>
              <span>{{ application.category }}</span>
            </button>
          </li>
        </ul>
      </section>

      <section class="detail-panel" aria-labelledby="detail-title">
        <div v-if="detailLoading" class="detail-loading" role="status" aria-label="Memuat detail">
          <AppSkeleton height="36px" width="70%" />
          <AppSkeleton height="180px" radius="12px" />
        </div>

        <AppAlert v-else-if="actionError" variant="error" title="Tindakan belum selesai">
          {{ actionError }}
        </AppAlert>

        <AppEmptyState
          v-else-if="!selected"
          title="Pilih pengajuan"
          description="Pilih item antrean untuk melihat metadata dan memutuskan."
        />

        <template v-else>
          <div class="section-heading">
            <div>
              <p class="eyebrow">{{ selected.type === 'FORMAL' ? 'Formal' : 'Community' }}</p>
              <h2 id="detail-title">{{ selected.name }}</h2>
            </div>
            <span class="status-badge" :class="`status-badge--${selected.status.toLowerCase()}`">
              {{ selected.status }}
            </span>
          </div>

          <AppAlert
            v-if="selected.possible_community_duplicate"
            variant="warning"
            title="Kandidat duplikat Community"
          >
            Nama ini pernah disetujui sebelumnya. Nama saja belum membuktikan bahwa komunitasnya sama atau berbeda; periksa metadata dan putuskan manual.
          </AppAlert>

          <dl class="application-details">
            <div><dt>Kategori/bidang</dt><dd>{{ selected.category }}</dd></div>
            <div><dt>Deskripsi</dt><dd>{{ selected.description }}</dd></div>
            <div><dt>Institusi</dt><dd>{{ selected.institution || 'Tidak dicantumkan' }}</dd></div>
            <div><dt>Nama perwakilan</dt><dd>{{ selected.representative_name }}</dd></div>
            <div><dt>Jabatan</dt><dd>{{ selected.representative_position }}</dd></div>
            <div><dt>Email</dt><dd>{{ selected.representative_email || 'Tidak dicantumkan' }}</dd></div>
            <div><dt>Telepon/kontak</dt><dd>{{ selected.representative_phone || 'Tidak dicantumkan' }}</dd></div>
            <div><dt>Media sosial</dt><dd>{{ selected.social_link || 'Tidak dicantumkan' }}</dd></div>
            <div v-if="selected.decision_reason"><dt>Alasan keputusan</dt><dd>{{ selected.decision_reason }}</dd></div>
          </dl>

          <form v-if="selected.status === 'PENDING'" class="decision-form" @submit.prevent>
            <label class="field" for="decision-reason">
              <span>Alasan keputusan</span>
              <textarea
                id="decision-reason"
                v-model.trim="reason"
                minlength="3"
                maxlength="2000"
                rows="3"
                required
              ></textarea>
            </label>
            <p class="form-hint">Alasan dicatat untuk keputusan approve maupun reject.</p>
            <div class="decision-actions">
              <AppButton
                type="button"
                :loading="deciding"
                :disabled="deciding || reason.length < 3"
                @click="decide('approve')"
              >
                Setujui &amp; tetapkan CIO
              </AppButton>
              <AppButton
                type="button"
                variant="danger"
                :loading="deciding"
                :disabled="deciding || reason.length < 3"
                @click="decide('reject')"
              >
                Tolak pengajuan
              </AppButton>
            </div>
          </form>
        </template>
      </section>
    </div>
  </section>
</template>

<style scoped>
.admin-applications-page {
  display: grid;
  gap: 1.5rem;
}

.page-heading {
  max-width: 52rem;
}

.page-heading h1,
.section-heading h2 {
  margin: 0;
  font-size: clamp(1.6rem, 3vw, 2.2rem);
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

.review-layout {
  display: grid;
  grid-template-columns: minmax(16rem, 0.8fr) minmax(0, 1.6fr);
  align-items: start;
  gap: 1rem;
}

.queue-panel,
.detail-panel {
  display: grid;
  min-width: 0;
  gap: 1rem;
  padding: clamp(1rem, 2.5vw, 1.4rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
}

.section-heading {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.section-heading h2 {
  font-size: var(--text-xl);
  overflow-wrap: anywhere;
}

.queue-list {
  display: grid;
  gap: 0.65rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.queue-item {
  display: grid;
  width: 100%;
  gap: 0.2rem;
  padding: 0.85rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  background: var(--surface);
  color: var(--text);
  text-align: left;
  cursor: pointer;
}

.queue-item:hover,
.queue-item[aria-current='true'] {
  border-color: var(--brand-300);
  background: var(--brand-50);
}

.queue-item strong {
  overflow-wrap: anywhere;
}

.queue-item span:last-child,
.queue-item__type,
.form-hint {
  color: var(--muted);
  font-size: var(--text-xs);
}

.application-details {
  display: grid;
  gap: 0.8rem;
  margin: 0;
}

.application-details > div {
  display: grid;
  grid-template-columns: minmax(8rem, 0.4fr) minmax(0, 1fr);
  gap: 0.75rem;
  padding-bottom: 0.65rem;
  border-bottom: 1px solid var(--border);
}

.application-details dt {
  color: var(--muted);
  font-size: var(--text-sm);
  font-weight: 600;
}

.application-details dd {
  min-width: 0;
  margin: 0;
  color: var(--text);
  font-size: var(--text-sm);
  overflow-wrap: anywhere;
  white-space: pre-wrap;
}

.decision-form {
  display: grid;
  gap: 0.7rem;
  padding-top: 1rem;
  border-top: 1px solid var(--border);
}

.field {
  display: grid;
  gap: 0.35rem;
  color: var(--text-soft);
  font-size: var(--text-sm);
  font-weight: 600;
}

.field textarea {
  width: 100%;
  padding: 0.7rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-weight: 400;
  resize: vertical;
}

.form-hint {
  margin: 0;
}

.decision-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.status-badge {
  padding: 0.3rem 0.6rem;
  border-radius: var(--radius-full);
  background: var(--warn-bg);
  color: var(--warn);
  font-size: var(--text-xs);
  font-weight: 700;
}

.status-badge--approved {
  background: var(--ok-bg);
  color: var(--ok);
}

.status-badge--rejected {
  background: var(--error-bg);
  color: var(--error);
}

.detail-loading {
  display: grid;
  gap: 0.8rem;
}

@media (max-width: 780px) {
  .review-layout {
    grid-template-columns: 1fr;
  }

  .application-details > div {
    grid-template-columns: 1fr;
    gap: 0.2rem;
  }
}
</style>
