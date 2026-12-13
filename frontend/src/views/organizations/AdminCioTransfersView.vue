<script setup>
import { onMounted, reactive, ref } from 'vue'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'

const transfers = ref([])
const organizations = ref([])
const loading = ref(false)
const submitting = ref(false)
const actingId = ref(null)
const error = ref(null)
const feedback = ref(null)
const decisionReasons = reactive({})
const recoveryForm = reactive({
  organization_id: '',
  candidate_email: '',
  recovery_reason: '',
  verification_notes: '',
})

const statusLabels = {
  PENDING_CANDIDATE: 'Menunggu calon CIO',
  PENDING_ADMIN: 'Menunggu keputusan Admin',
  DECLINED: 'Ditolak calon CIO',
  APPROVED: 'Disetujui',
  REJECTED: 'Ditolak Admin',
}

async function load() {
  loading.value = true
  error.value = null

  try {
    const [transferResponse, organizationResponse] = await Promise.all([
      api.get('/admin/cio-transfers'),
      api.get('/admin/cio-transfers/recovery-organizations'),
    ])
    transfers.value = transferResponse.data.data ?? []
    organizations.value = organizationResponse.data.data ?? []
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Gagal memuat antrean transfer CIO.'
  } finally {
    loading.value = false
  }
}

async function decide(transfer, approve) {
  actingId.value = transfer.id
  error.value = null
  feedback.value = null

  try {
    await api.post(
      `/admin/cio-transfers/${transfer.id}/${approve ? 'approve' : 'reject'}`,
      { reason: decisionReasons[transfer.id] },
    )
    feedback.value = approve
      ? 'Transfer disetujui; CIO utama organisasi telah diperbarui.'
      : 'Transfer ditolak; CIO aktif tidak berubah.'
    decisionReasons[transfer.id] = ''
    await load()
  } catch (err) {
    error.value =
      err.response?.data?.message ??
      Object.values(err.response?.data?.errors ?? {}).flat()[0] ??
      'Gagal menyimpan keputusan transfer.'
  } finally {
    actingId.value = null
  }
}

async function startRecovery() {
  submitting.value = true
  error.value = null
  feedback.value = null

  try {
    await api.post(`/admin/cio-transfers/recovery/${recoveryForm.organization_id}`, {
      candidate_email: recoveryForm.candidate_email,
      recovery_reason: recoveryForm.recovery_reason,
      verification_notes: recoveryForm.verification_notes,
    })
    recoveryForm.organization_id = ''
    recoveryForm.candidate_email = ''
    recoveryForm.recovery_reason = ''
    recoveryForm.verification_notes = ''
    feedback.value = 'Pemulihan dimulai dan menunggu penerimaan calon CIO.'
    await load()
  } catch (err) {
    error.value =
      err.response?.data?.message ??
      Object.values(err.response?.data?.errors ?? {}).flat()[0] ??
      'Gagal memulai pemulihan CIO.'
  } finally {
    submitting.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="cio-admin-page" aria-labelledby="cio-admin-title">
    <header class="page-intro">
      <div>
        <p class="eyebrow">Admin platform</p>
        <h1 id="cio-admin-title">Review transfer CIO</h1>
        <p class="page-intro__lead">
          Transfer biasa hanya dapat diputuskan setelah calon CIO menerima. Persetujuan
          memperbarui CIO secara atomik; penolakan tidak mengubah kepemilikan.
        </p>
      </div>
    </header>

    <AppAlert v-if="feedback" variant="success" title="Berhasil">
      {{ feedback }}
    </AppAlert>
    <AppAlert v-if="error" variant="error" title="Aksi belum tersimpan">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <section class="transfer-panel" aria-labelledby="recovery-title">
      <div>
        <p class="eyebrow">Prosedur khusus</p>
        <h2 id="recovery-title">Pemulihan CIO tidak aktif atau tidak dapat dihubungi</h2>
        <p class="muted">
          Catat alasan dan langkah verifikasi. Calon CIO tetap harus menerima, lalu Admin
          memutuskan transfer. Perubahan CIO tidak berlaku sebelum kedua langkah selesai.
        </p>
      </div>

      <form class="recovery-form" @submit.prevent="startRecovery">
        <div class="field">
          <label for="recovery-organization">Organisasi</label>
          <select id="recovery-organization" v-model="recoveryForm.organization_id" required>
            <option value="" disabled>Pilih organisasi</option>
            <option v-for="organization in organizations" :key="organization.id" :value="String(organization.id)">
              {{ organization.name }} · CIO saat ini: {{ organization.current_cio }}
            </option>
          </select>
        </div>
        <div class="field">
          <label for="recovery-candidate">Email akun calon CIO</label>
          <input id="recovery-candidate" v-model.trim="recoveryForm.candidate_email" type="email" required />
        </div>
        <div class="field">
          <label for="recovery-reason">Alasan pemulihan</label>
          <textarea id="recovery-reason" v-model.trim="recoveryForm.recovery_reason" minlength="20" maxlength="2000" rows="3" required />
        </div>
        <div class="field">
          <label for="verification-notes">Bukti upaya kontak/verifikasi</label>
          <textarea id="verification-notes" v-model.trim="recoveryForm.verification_notes" minlength="20" maxlength="4000" rows="4" required />
        </div>
        <AppButton type="submit" :loading="submitting" :disabled="submitting || !organizations.length">
          Mulai pemulihan
        </AppButton>
      </form>
    </section>

    <div v-if="loading" class="transfer-loading" role="status" aria-label="Memuat antrean">
      <span class="sr-only">Memuat antrean transfer...</span>
      <AppSkeleton v-for="item in 3" :key="item" height="180px" radius="16px" />
    </div>

    <div v-else-if="transfers.length" class="transfer-list">
      <article v-for="transfer in transfers" :key="transfer.id" class="transfer-panel">
        <header class="transfer-panel__head">
          <div>
            <p class="eyebrow">{{ transfer.mode === 'RECOVERY' ? 'Pemulihan Admin' : 'Transfer reguler' }}</p>
            <h2>{{ transfer.organization?.name }}</h2>
          </div>
          <span class="transfer-status">{{ statusLabels[transfer.status] ?? transfer.status }}</span>
        </header>

        <dl class="transfer-details">
          <div><dt>CIO saat pengajuan</dt><dd>{{ transfer.old_cio?.name }}</dd></div>
          <div><dt>Calon CIO</dt><dd>{{ transfer.candidate?.name }}</dd></div>
          <div><dt>Status penerimaan</dt><dd>{{ transfer.candidate_status }}</dd></div>
          <div v-if="transfer.reason"><dt>Catatan pengajuan</dt><dd>{{ transfer.reason }}</dd></div>
          <div v-if="transfer.recovery_reason"><dt>Alasan pemulihan</dt><dd>{{ transfer.recovery_reason }}</dd></div>
          <div v-if="transfer.verification_notes"><dt>Catatan verifikasi</dt><dd>{{ transfer.verification_notes }}</dd></div>
          <div v-if="transfer.candidate_response_reason"><dt>Alasan calon</dt><dd>{{ transfer.candidate_response_reason }}</dd></div>
          <div v-if="transfer.decision_reason"><dt>Alasan keputusan</dt><dd>{{ transfer.decision_reason }}</dd></div>
        </dl>

        <div v-if="transfer.status === 'PENDING_ADMIN'" class="decision-form">
          <div class="field">
            <label :for="`decision-reason-${transfer.id}`">Catatan keputusan Admin</label>
            <textarea
              :id="`decision-reason-${transfer.id}`"
              v-model.trim="decisionReasons[transfer.id]"
              minlength="10"
              maxlength="2000"
              rows="2"
              required
            />
          </div>
          <div class="decision-actions">
            <AppButton
              :loading="actingId === transfer.id"
              :disabled="actingId === transfer.id || !decisionReasons[transfer.id]?.trim()"
              @click="decide(transfer, true)"
            >
              Setujui transfer
            </AppButton>
            <AppButton
              variant="secondary"
              :loading="actingId === transfer.id"
              :disabled="actingId === transfer.id || !decisionReasons[transfer.id]?.trim()"
              @click="decide(transfer, false)"
            >
              Tolak
            </AppButton>
          </div>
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
      title="Belum ada permintaan transfer"
      description="Permintaan biasa dan pemulihan CIO akan tercatat di antrean ini."
    />
  </section>
</template>

<style scoped>
.cio-admin-page {
  display: grid;
  gap: 1.25rem;
}

.page-intro__lead,
.muted {
  max-width: 48rem;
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

.recovery-form,
.transfer-details {
  display: grid;
  gap: 0.85rem;
}

.field,
.transfer-details div {
  display: grid;
  gap: 0.3rem;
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
  margin: 0;
}

.transfer-details dd {
  margin: 0;
  overflow-wrap: anywhere;
  white-space: pre-wrap;
}

.decision-form {
  display: grid;
  gap: 0.75rem;
  padding-top: 0.8rem;
  border-top: 1px solid var(--border);
}

.decision-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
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
