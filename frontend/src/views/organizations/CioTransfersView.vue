<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()
const transfers = ref([])
const organizations = ref([])
const loading = ref(false)
const error = ref(null)
const feedback = ref(null)
const submitting = ref(false)
const respondingId = ref(null)
const declineReasons = reactive({})
const form = reactive({
  organization_id: String(route.query.organization_id ?? ''),
  candidate_email: '',
  reason: '',
})

const canStartTransfer = computed(() => auth.isCio && organizations.value.length > 0)
const statusLabels = {
  PENDING_CANDIDATE: 'Menunggu penerimaan calon CIO',
  PENDING_ADMIN: 'Menunggu verifikasi Admin',
  DECLINED: 'Ditolak calon CIO',
  APPROVED: 'Disetujui',
  REJECTED: 'Ditolak Admin',
}

async function load() {
  loading.value = true
  error.value = null

  try {
    await auth.fetchUser()
    const [transferResponse, organizationResponse] = await Promise.all([
      api.get('/cio-transfers/mine'),
      auth.isCio ? api.get('/organizations') : Promise.resolve({ data: { data: [] } }),
    ])

    transfers.value = transferResponse.data.data ?? []
    organizations.value = organizationResponse.data.data ?? []

    if (!form.organization_id && organizations.value.length === 1) {
      form.organization_id = String(organizations.value[0].id)
    }
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Gagal memuat riwayat transfer CIO.'
  } finally {
    loading.value = false
  }
}

async function submit() {
  submitting.value = true
  error.value = null
  feedback.value = null

  try {
    await api.post(`/organizations/${form.organization_id}/cio-transfers`, {
      candidate_email: form.candidate_email,
      reason: form.reason || null,
    })
    form.candidate_email = ''
    form.reason = ''
    feedback.value = 'Permintaan transfer terkirim kepada calon CIO.'
    await load()
  } catch (err) {
    error.value =
      err.response?.data?.message ??
      Object.values(err.response?.data?.errors ?? {}).flat()[0] ??
      'Gagal mengajukan transfer CIO.'
  } finally {
    submitting.value = false
  }
}

async function respond(transfer, accept) {
  respondingId.value = transfer.id
  error.value = null
  feedback.value = null

  try {
    const endpoint = `/cio-transfers/${transfer.id}/${accept ? 'accept' : 'decline'}`
    await api.post(endpoint, accept ? {} : { reason: declineReasons[transfer.id] })
    feedback.value = accept
      ? 'Penerimaan tersimpan. Transfer menunggu keputusan Admin.'
      : 'Penolakan tersimpan; CIO saat ini tetap berwenang.'
    await load()
  } catch (err) {
    error.value =
      err.response?.data?.message ??
      Object.values(err.response?.data?.errors ?? {}).flat()[0] ??
      'Gagal menyimpan respons transfer.'
  } finally {
    respondingId.value = null
  }
}

onMounted(load)
</script>

<template>
  <section class="cio-transfer-page" aria-labelledby="cio-transfer-title">
    <header class="page-intro">
      <div>
        <p class="eyebrow">Kewenangan organisasi</p>
        <h1 id="cio-transfer-title">Transfer CIO</h1>
        <p class="page-intro__lead">
          Transfer baru berlaku setelah calon CIO menerima dan Admin platform menyetujui.
          CIO saat ini tetap berwenang sampai keputusan tersebut.
        </p>
      </div>
    </header>

    <AppAlert v-if="feedback" variant="success" title="Berhasil">
      {{ feedback }}
    </AppAlert>
    <AppAlert v-if="error" variant="error" title="Transfer belum diproses">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <section v-if="canStartTransfer" class="transfer-panel" aria-labelledby="request-transfer-title">
      <div>
        <p class="eyebrow">CIO aktif</p>
        <h2 id="request-transfer-title">Ajukan transfer</h2>
      </div>

      <form class="transfer-form" @submit.prevent="submit">
        <div class="field">
          <label for="transfer-organization">Organisasi</label>
          <select id="transfer-organization" v-model="form.organization_id" required>
            <option value="" disabled>Pilih organisasi</option>
            <option v-for="organization in organizations" :key="organization.id" :value="String(organization.id)">
              {{ organization.name }}
            </option>
          </select>
        </div>
        <div class="field">
          <label for="candidate-email">Email akun calon CIO</label>
          <input id="candidate-email" v-model.trim="form.candidate_email" type="email" required />
        </div>
        <div class="field">
          <label for="transfer-reason">Catatan (opsional)</label>
          <textarea id="transfer-reason" v-model.trim="form.reason" rows="3" maxlength="2000" />
        </div>
        <AppButton type="submit" :loading="submitting" :disabled="submitting">
          Kirim permintaan
        </AppButton>
      </form>
    </section>

    <div v-if="loading" class="transfer-loading" role="status" aria-label="Memuat transfer CIO">
      <span class="sr-only">Memuat riwayat transfer...</span>
      <AppSkeleton v-for="item in 2" :key="item" height="150px" radius="16px" />
    </div>

    <div v-else-if="transfers.length" class="transfer-list">
      <article v-for="transfer in transfers" :key="transfer.id" class="transfer-panel">
        <header class="transfer-panel__head">
          <div>
            <p class="eyebrow">{{ transfer.mode === 'RECOVERY' ? 'Pemulihan Admin' : 'Transfer CIO' }}</p>
            <h2>{{ transfer.organization?.name }}</h2>
          </div>
          <span class="transfer-status">{{ statusLabels[transfer.status] ?? transfer.status }}</span>
        </header>

        <dl class="transfer-details">
          <div><dt>CIO saat pengajuan</dt><dd>{{ transfer.old_cio?.name }}</dd></div>
          <div><dt>Calon CIO</dt><dd>{{ transfer.candidate?.name }}</dd></div>
          <div v-if="transfer.reason"><dt>Catatan pengajuan</dt><dd>{{ transfer.reason }}</dd></div>
          <div v-if="transfer.recovery_reason"><dt>Alasan pemulihan</dt><dd>{{ transfer.recovery_reason }}</dd></div>
          <div v-if="transfer.verification_notes"><dt>Catatan verifikasi</dt><dd>{{ transfer.verification_notes }}</dd></div>
          <div v-if="transfer.decision_reason"><dt>Alasan keputusan Admin</dt><dd>{{ transfer.decision_reason }}</dd></div>
        </dl>

        <div v-if="transfer.candidate_status === 'PENDING' && transfer.candidate?.id === auth.user?.id" class="response-actions">
          <AppButton
            :loading="respondingId === transfer.id"
            :disabled="respondingId === transfer.id"
            @click="respond(transfer, true)"
          >
            Terima transfer
          </AppButton>
          <div class="field">
            <label :for="`decline-reason-${transfer.id}`">Alasan menolak</label>
            <input :id="`decline-reason-${transfer.id}`" v-model.trim="declineReasons[transfer.id]" required />
          </div>
          <AppButton
            variant="secondary"
            :loading="respondingId === transfer.id"
            :disabled="respondingId === transfer.id || !declineReasons[transfer.id]?.trim()"
            @click="respond(transfer, false)"
          >
            Tolak
          </AppButton>
        </div>

        <ol v-if="transfer.history?.length" class="transfer-history">
          <li v-for="(entry, index) in transfer.history" :key="`${entry.action}-${index}`">
            <strong>{{ entry.action.replaceAll('_', ' ') }}</strong>
            <span>{{ entry.actor?.name }} · {{ new Date(entry.occurred_at).toLocaleString() }}</span>
            <p v-if="entry.reason">{{ entry.reason }}</p>
          </li>
        </ol>
      </article>
    </div>

    <AppEmptyState
      v-else-if="!loading"
      title="Belum ada riwayat transfer"
      description="Permintaan transfer yang Anda ajukan atau terima akan tercatat di sini."
    />
  </section>
</template>

<style scoped>
.cio-transfer-page {
  display: grid;
  gap: 1.25rem;
}

.page-intro__lead {
  max-width: 46rem;
  margin: 0.45rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.6;
}

.transfer-loading,
.transfer-list {
  display: grid;
  gap: 1rem;
}

.transfer-panel {
  display: grid;
  gap: 1rem;
  padding: clamp(1.1rem, 3vw, 1.5rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
}

.transfer-panel__head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  padding-bottom: 0.8rem;
  border-bottom: 1px solid var(--border);
}

.transfer-panel__head h2,
.transfer-panel h2 {
  margin: 0;
  font-size: var(--text-lg);
}

.transfer-status {
  color: var(--brand-700);
  font-size: var(--text-sm);
  font-weight: 700;
}

.transfer-form {
  display: grid;
  gap: 0.9rem;
}

.field {
  display: grid;
  gap: 0.35rem;
}

.field label,
.transfer-details dt {
  color: var(--text-soft);
  font-size: var(--text-xs);
  font-weight: 700;
}

.field input,
.field select,
.field textarea {
  width: 100%;
  min-height: 44px;
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--text);
  font: inherit;
}

.transfer-details {
  display: grid;
  gap: 0.75rem;
  margin: 0;
}

.transfer-details div {
  display: grid;
  gap: 0.2rem;
}

.transfer-details dd {
  margin: 0;
  overflow-wrap: anywhere;
  white-space: pre-wrap;
}

.response-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: end;
  gap: 0.75rem;
}

.response-actions .field {
  flex: 1 1 14rem;
}

.transfer-history {
  display: grid;
  gap: 0.6rem;
  margin: 0;
  padding: 0.8rem 0 0;
  border-top: 1px solid var(--border);
  list-style: none;
}

.transfer-history li {
  display: grid;
  gap: 0.2rem;
  font-size: var(--text-xs);
}

.transfer-history span {
  color: var(--muted);
}

.transfer-history p {
  margin: 0;
  white-space: pre-wrap;
}
</style>
