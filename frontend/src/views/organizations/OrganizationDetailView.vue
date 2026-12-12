<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { formatDateTime } from '@/utils/format'

const route = useRoute()
const auth = useAuthStore()
const organizationId = route.params.id

const organization = ref(null)
const loading = ref(false)
const error = ref(null)
const isAdmin = computed(() => auth.hasRole('SUPER_ADMIN'))
const transfers = ref([])
const transferLoading = ref(false)
const statusForm = reactive({ status: '', reason: '' })
const statusSaving = ref(false)
const statusMessage = ref(null)
const statusError = ref(null)
const transferDecisionReasons = reactive({})
const transferActingId = ref(null)
const cioTransfers = ref([])
const transferForm = reactive({ candidate_email: '', reason: '' })
const transferSubmitting = ref(false)
const organizationEvents = ref([])
const eventsLoading = ref(false)

const form = reactive({ name: '', type: '' })
const canManageOrganization = computed(() =>
  auth.user?.cio_organizations?.some(
    (organization) => String(organization.id) === String(organizationId),
  ) ?? false,
)
const saving = ref(false)
const saveMessage = ref(null)
const saveError = ref(null)

const memberForm = reactive({ user_id: '', role: 'MEMBER' })
const memberError = ref(null)
const memberSaving = ref(false)

async function load() {
  loading.value = true
  error.value = null

  try {
    const { data } = await api.get(`/organizations/${organizationId}`)
    organization.value = data.data
    form.name = data.data.name
    form.type = data.data.type
    statusForm.status = data.data.status

    if (isAdmin.value) {
      transferLoading.value = true
      const transferResponse = await api.get('/admin/cio-transfers')
      transfers.value = (transferResponse.data.data ?? []).filter(
        (transfer) => String(transfer.organization?.id) === String(organizationId),
      )
    }

    if (canManageOrganization.value) {
      transferLoading.value = true
      const transferResponse = await api.get('/cio-transfers/mine')
      cioTransfers.value = (transferResponse.data.data ?? []).filter(
        (transfer) => String(transfer.organization?.id) === String(organizationId),
      )

      eventsLoading.value = true
      const eventResponse = await api.get('/events', {
        params: { mine: 1, organization_id: organizationId },
      })
      organizationEvents.value = eventResponse.data.data ?? []
    }
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Gagal memuat organisasi.'
  } finally {
    transferLoading.value = false
    eventsLoading.value = false
    loading.value = false
  }
}

async function save() {
  saving.value = true
  saveMessage.value = null
  saveError.value = null

  try {
    const { data } = await api.put(`/organizations/${organizationId}`, form)
    organization.value = data.data
    saveMessage.value = 'Perubahan disimpan.'
  } catch (err) {
    saveError.value =
      err.response?.data?.message ??
      Object.values(err.response?.data?.errors ?? {}).flat()[0] ??
      'Gagal menyimpan perubahan.'
  } finally {
    saving.value = false
  }
}

async function addMember() {
  memberSaving.value = true
  memberError.value = null

  try {
    await api.post(`/organizations/${organizationId}/members`, {
      user_id: Number(memberForm.user_id),
      role: memberForm.role,
    })
    memberForm.user_id = ''
    memberForm.role = 'MEMBER'
    await load()
  } catch (err) {
    memberError.value =
      err.response?.data?.message ??
      Object.values(err.response?.data?.errors ?? {}).flat()[0] ??
      'Gagal menambah anggota.'
  } finally {
    memberSaving.value = false
  }
}

async function updateRole(member, role) {
  memberError.value = null

  try {
    await api.put(`/organizations/${organizationId}/members/${member.user.id}`, { role })
    await load()
  } catch (err) {
    memberError.value = err.response?.data?.message ?? 'Gagal mengubah role anggota.'
  }
}

async function removeMember(member) {
  memberError.value = null

  try {
    await api.delete(`/organizations/${organizationId}/members/${member.user.id}`)
    await load()
  } catch (err) {
    memberError.value = err.response?.data?.message ?? 'Gagal menghapus anggota.'
  }
}

async function changeStatus() {
  statusSaving.value = true
  statusMessage.value = null
  statusError.value = null

  try {
    const { data } = await api.patch(`/organizations/${organizationId}/status`, statusForm)
    organization.value = { ...organization.value, ...data.data }
    statusMessage.value = 'Status organisasi berhasil diperbarui.'
  } catch (requestError) {
    statusError.value =
      requestError.response?.data?.message ??
      Object.values(requestError.response?.data?.errors ?? {}).flat()[0] ??
      'Status organisasi tidak dapat diperbarui.'
  } finally {
    statusSaving.value = false
  }
}

async function decideTransfer(transfer, approve) {
  transferActingId.value = transfer.id
  statusError.value = null

  try {
    await api.post(
      `/admin/cio-transfers/${transfer.id}/${approve ? 'approve' : 'reject'}`,
      { reason: transferDecisionReasons[transfer.id] },
    )
    statusMessage.value = approve
      ? 'Transfer CIO disetujui.'
      : 'Transfer CIO ditolak.'
    await load()
  } catch (requestError) {
    statusError.value =
      requestError.response?.data?.message ??
      Object.values(requestError.response?.data?.errors ?? {}).flat()[0] ??
      'Keputusan transfer belum dapat disimpan.'
  } finally {
    transferActingId.value = null
  }
}

async function submitTransfer() {
  transferSubmitting.value = true
  statusError.value = null
  statusMessage.value = null

  try {
    await api.post(`/organizations/${organizationId}/cio-transfers`, {
      candidate_email: transferForm.candidate_email,
      reason: transferForm.reason || null,
    })
    transferForm.candidate_email = ''
    transferForm.reason = ''
    statusMessage.value = 'Permintaan transfer terkirim kepada calon CIO.'
    await load()
  } catch (requestError) {
    statusError.value =
      requestError.response?.data?.message ??
      Object.values(requestError.response?.data?.errors ?? {}).flat()[0] ??
      'Permintaan transfer belum dapat dibuat.'
  } finally {
    transferSubmitting.value = false
  }
}

async function scrollToTransfer() {
  if (!['transfer', 'events'].includes(route.query.tab)) return
  await nextTick()
  const targetId = route.query.tab === 'events'
    ? 'organization-events'
    : 'organization-transfer-cio'
  document.getElementById(targetId)?.scrollIntoView({
    behavior: 'smooth',
    block: 'start',
  })
}

onMounted(async () => {
  await load()
  await scrollToTransfer()
})
</script>

<template>
  <section class="organization-detail" aria-labelledby="organization-title">
    <div v-if="loading" class="organization-loading" role="status" aria-label="Memuat organisasi">
      <span class="sr-only">Memuat organisasi...</span>
      <AppSkeleton height="36px" width="50%" />
      <AppSkeleton height="180px" radius="16px" />
      <AppSkeleton height="240px" radius="16px" />
    </div>

    <AppAlert v-else-if="error" variant="error" title="Organisasi belum bisa dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <template v-else-if="organization">
      <header class="organization-detail__head">
        <div class="organization-detail__title">
          <RouterLink :to="{ name: 'organizations' }" class="organization-back">
            Semua organisasi
          </RouterLink>
          <p class="eyebrow">Detail Organisasi</p>
          <h1 id="organization-title">{{ organization.name }}</h1>
        </div>
      </header>

      <section class="organization-panel" aria-labelledby="organization-data-title">
        <header class="organization-panel__head">
          <div>
            <p class="eyebrow">Informasi dasar</p>
            <h2 id="organization-data-title">Data organisasi</h2>
          </div>
          <span class="organization-status" :class="`organization-status--${organization.status.toLowerCase()}`">
            {{ organization.status === 'ACTIVE' ? 'Aktif' : 'Tidak aktif' }}
          </span>
        </header>

        <form
          v-if="canManageOrganization"
          class="organization-form organization-form--detail"
          @submit.prevent="save"
        >
          <div class="field">
            <label for="detail-name">Nama</label>
            <input id="detail-name" v-model.trim="form.name" required />
          </div>

          <div class="field">
            <label for="detail-type">Tipe</label>
            <input id="detail-type" v-model.trim="form.type" required />
          </div>
          <AppButton type="submit" :loading="saving" :disabled="saving">Simpan perubahan</AppButton>
        </form>

        <p v-else class="muted">
          Status organisasi hanya dapat diubah oleh Admin platform.
        </p>

        <AppButton
          v-if="canManageOrganization"
          :to="`/organizations/${organization.id}?tab=transfer`"
          variant="secondary"
        >
          Kelola transfer CIO
        </AppButton>

        <AppAlert v-if="saveError" variant="error" title="Perubahan belum tersimpan">
          {{ saveError }}
        </AppAlert>
        <p v-if="saveMessage" class="form-success" role="status">{{ saveMessage }}</p>
      </section>

      <section
        v-if="canManageOrganization"
        id="organization-events"
        class="organization-panel"
        aria-labelledby="organization-events-title"
      >
        <header class="organization-panel__head">
          <div>
            <p class="eyebrow">Pengelolaan kegiatan</p>
            <h2 id="organization-events-title">Event Organisasi</h2>
          </div>
          <AppButton :to="{ name: 'event-create' }" size="sm">
            Tambah event
          </AppButton>
        </header>

        <div v-if="eventsLoading" role="status" class="transfer-loading">Memuat event organisasi...</div>
        <ul v-else-if="organizationEvents.length" class="organization-event-list">
          <li v-for="event in organizationEvents" :key="event.id">
            <div>
              <strong>{{ event.title }}</strong>
              <p>{{ formatDateTime(event.event_start) }} · {{ event.location }}</p>
            </div>
            <div class="organization-event-actions">
              <AppButton :to="{ name: 'event-edit', params: { id: event.id } }" size="sm" variant="secondary">
                Kelola
              </AppButton>
              <AppButton :to="{ name: 'event-report', params: { id: event.id } }" size="sm" variant="secondary">
                Laporan
              </AppButton>
            </div>
          </li>
        </ul>
        <AppEmptyState
          v-else
          title="Belum ada event"
          description="Tambahkan event untuk mulai mengelola kegiatan organisasi."
        />
      </section>

      <section
        v-if="canManageOrganization"
        id="organization-transfer-cio"
        class="organization-panel"
        aria-labelledby="organization-cio-transfer-title"
      >
        <header class="organization-panel__head">
          <div>
            <p class="eyebrow">Kepemilikan organisasi</p>
            <h2 id="organization-cio-transfer-title">Transfer CIO</h2>
          </div>
        </header>

        <dl v-if="organization.cio" class="detail-facts">
          <div><dt>CIO saat ini</dt><dd>{{ organization.cio.name }}</dd></div>
          <div><dt>Email CIO</dt><dd>{{ organization.cio.email }}</dd></div>
        </dl>

        <form class="organization-form transfer-submit-form" @submit.prevent="submitTransfer">
          <div class="field">
            <label for="transfer-candidate-email">Email calon CIO</label>
            <input id="transfer-candidate-email" v-model.trim="transferForm.candidate_email" type="email" required />
          </div>
          <div class="field">
            <label for="transfer-request-reason">Alasan transfer</label>
            <input id="transfer-request-reason" v-model.trim="transferForm.reason" maxlength="2000" />
          </div>
          <AppButton type="submit" :loading="transferSubmitting" :disabled="transferSubmitting">
            Ajukan transfer
          </AppButton>
        </form>

        <div v-if="transferLoading" role="status" class="transfer-loading">Memuat riwayat transfer...</div>
        <AppEmptyState
          v-else-if="!cioTransfers.length"
          title="Belum ada permohonan transfer"
          description="Permohonan transfer dan riwayat keputusan akan tampil di sini."
        />

        <article v-for="transfer in cioTransfers" :key="transfer.id" class="transfer-card">
          <div class="transfer-card__head">
            <div>
              <strong>{{ transfer.old_cio?.name }} → {{ transfer.candidate?.name }}</strong>
              <p>{{ formatDateTime(transfer.created_at) }}</p>
            </div>
            <span class="transfer-status">{{ transfer.status }}</span>
          </div>
          <dl class="detail-facts">
            <div><dt>Status calon</dt><dd>{{ transfer.candidate_status }}</dd></div>
            <div v-if="transfer.reason"><dt>Alasan pengajuan</dt><dd>{{ transfer.reason }}</dd></div>
            <div v-if="transfer.decision_reason"><dt>Keputusan Admin</dt><dd>{{ transfer.decision_reason }}</dd></div>
          </dl>
        </article>
      </section>

      <section v-if="isAdmin" class="organization-panel" aria-labelledby="organization-cio-title">
        <header class="organization-panel__head">
          <div>
            <p class="eyebrow">Kepemilikan</p>
            <h2 id="organization-cio-title">Informasi CIO</h2>
          </div>
        </header>
        <dl v-if="organization.cio" class="detail-facts">
          <div><dt>Nama CIO</dt><dd>{{ organization.cio.name }}</dd></div>
          <div><dt>Email CIO</dt><dd>{{ organization.cio.email }}</dd></div>
        </dl>
        <AppEmptyState
          v-else
          title="CIO belum ditetapkan"
          description="Organisasi belum memiliki CIO utama yang tervalidasi."
        />

        <form class="organization-form status-form" @submit.prevent="changeStatus">
          <div class="field">
            <label for="organization-status">Status organisasi</label>
            <select id="organization-status" v-model="statusForm.status" required>
              <option value="ACTIVE">Aktif</option>
              <option value="INACTIVE">Nonaktif</option>
              <option value="SUSPENDED">Ditangguhkan</option>
            </select>
          </div>
          <div class="field">
            <label for="organization-status-reason">Alasan perubahan</label>
            <textarea id="organization-status-reason" v-model.trim="statusForm.reason" minlength="3" maxlength="1000" rows="3" required />
          </div>
          <AppButton type="submit" :loading="statusSaving" :disabled="statusSaving || statusForm.reason.length < 3">
            Simpan status
          </AppButton>
        </form>
        <AppAlert v-if="statusError" variant="error">{{ statusError }}</AppAlert>
        <p v-if="statusMessage" class="form-success" role="status">{{ statusMessage }}</p>
      </section>

      <section v-if="isAdmin" class="organization-panel" aria-labelledby="organization-transfer-title">
        <header class="organization-panel__head">
          <div>
            <p class="eyebrow">Administrasi CIO</p>
            <h2 id="organization-transfer-title">Transfer CIO</h2>
          </div>
        </header>
        <div v-if="transferLoading" role="status">Memuat permohonan transfer...</div>
        <AppEmptyState
          v-else-if="!transfers.length"
          title="Belum ada permohonan transfer"
          description="Tidak ada riwayat atau permohonan transfer untuk organisasi ini."
        />
        <article v-for="transfer in transfers" :key="transfer.id" class="transfer-card">
          <div class="transfer-card__head">
            <div>
              <strong>{{ transfer.old_cio?.name ?? 'CIO saat ini' }} → {{ transfer.candidate?.name ?? 'Calon CIO' }}</strong>
              <p>{{ formatDateTime(transfer.created_at) }}</p>
            </div>
            <span class="transfer-status">{{ transfer.status }}</span>
          </div>
          <dl class="detail-facts">
            <div><dt>CIO saat ini</dt><dd>{{ transfer.old_cio?.name }}</dd></div>
            <div><dt>Calon CIO</dt><dd>{{ transfer.candidate?.name }}</dd></div>
            <div><dt>Status penerimaan</dt><dd>{{ transfer.candidate_status }}</dd></div>
            <div v-if="transfer.reason"><dt>Alasan</dt><dd>{{ transfer.reason }}</dd></div>
            <div v-if="transfer.decision_reason"><dt>Keputusan</dt><dd>{{ transfer.decision_reason }}</dd></div>
          </dl>
          <div v-if="transfer.status === 'PENDING_ADMIN'" class="transfer-decision">
            <div class="field">
              <label :for="`transfer-reason-${transfer.id}`">Alasan keputusan</label>
              <textarea
                :id="`transfer-reason-${transfer.id}`"
                v-model.trim="transferDecisionReasons[transfer.id]"
                minlength="10"
                maxlength="2000"
                rows="2"
                required
              />
            </div>
            <div class="decision-actions">
              <AppButton
                :loading="transferActingId === transfer.id"
                :disabled="transferActingId === transfer.id || !transferDecisionReasons[transfer.id]?.trim()"
                @click="decideTransfer(transfer, true)"
              >
                Setujui
              </AppButton>
              <AppButton
                variant="danger"
                :loading="transferActingId === transfer.id"
                :disabled="transferActingId === transfer.id || !transferDecisionReasons[transfer.id]?.trim()"
                @click="decideTransfer(transfer, false)"
              >
                Tolak
              </AppButton>
            </div>
          </div>
        </article>
      </section>

      <section
        v-if="canManageOrganization"
        class="organization-panel"
        aria-labelledby="organization-members-title"
      >
        <header class="organization-panel__head">
          <div>
            <p class="eyebrow">Tim penyelenggara</p>
            <h2 id="organization-members-title">Anggota</h2>
          </div>
          <span class="organization-member-count">
            {{ organization.members?.length ?? organization.members_count ?? 0 }} anggota
          </span>
        </header>

        <ul v-if="organization.members?.length" class="member-list">
          <li v-for="member in organization.members" :key="member.id">
            <div class="member-identity">
              <strong>{{ member.user?.name }}</strong>
              <p class="muted">{{ member.user?.email }}</p>
            </div>

            <div class="member-actions">
              <label class="member-role" :for="`member-role-${member.id}`">
                <span>Peran</span>
                <select
                  :id="`member-role-${member.id}`"
                  :value="member.role"
                  @change="updateRole(member, $event.target.value)"
                >
                  <option value="ADMIN">Admin</option>
                  <option value="MEMBER">Anggota</option>
                </select>
              </label>
              <AppButton
                type="button"
                variant="danger"
                size="sm"
                :aria-label="`Hapus ${member.user?.name ?? 'anggota'} dari organisasi`"
                @click="removeMember(member)"
              >
                Hapus
              </AppButton>
            </div>
          </li>
        </ul>

        <AppEmptyState
          v-else
          title="Belum ada anggota"
          description="Tambahkan anggota agar mereka dapat membantu mengelola kegiatan."
        />

        <form class="organization-form member-form" @submit.prevent="addMember">
          <div class="field">
            <label for="member-id">ID pengguna</label>
            <input id="member-id" v-model="memberForm.user_id" type="number" min="1" inputmode="numeric" required />
          </div>

          <div class="field">
            <label for="member-role">Peran</label>
            <select id="member-role" v-model="memberForm.role">
              <option value="MEMBER">Anggota</option>
              <option value="ADMIN">Admin</option>
            </select>
          </div>

          <AppButton type="submit" :loading="memberSaving" :disabled="memberSaving">
            Tambah anggota
          </AppButton>
        </form>

        <AppAlert v-if="memberError" variant="error" title="Perubahan anggota belum tersimpan">
          {{ memberError }}
        </AppAlert>
      </section>
    </template>
  </section>
</template>

<style scoped>
.organization-detail {
  display: grid;
  gap: 1.25rem;
}

.organization-loading {
  display: grid;
  gap: 0.75rem;
}

.organization-detail__head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 1rem;
}

.organization-back {
  display: inline-flex;
  min-height: 44px;
  align-items: center;
  color: var(--brand-700);
  font-size: var(--text-sm);
  font-weight: 600;
}

.organization-back:hover {
  text-decoration: underline;
  text-underline-offset: 0.2em;
}

.organization-detail__title h1 {
  margin: 0;
  font-size: clamp(1.8rem, 4vw, 2.5rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.1;
  overflow-wrap: anywhere;
}

.organization-panel {
  display: grid;
  gap: 1.25rem;
  padding: clamp(1.2rem, 3vw, 1.75rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
}

.organization-panel__head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.75rem;
  padding-bottom: 0.9rem;
  border-bottom: 1px solid var(--border);
}

.organization-panel__head h2 {
  margin: 0;
  font-size: var(--text-xl);
  letter-spacing: var(--tracking-tight);
}

.organization-panel__head .eyebrow {
  margin-bottom: 0.25rem;
}

.organization-status {
  padding: 0.25rem 0.55rem;
  border-radius: var(--radius-sm);
  font-size: var(--text-xs);
  font-weight: 700;
}

.organization-status--active {
  background: var(--ok-bg);
  color: var(--ok);
}

.organization-status--inactive {
  background: var(--bg-subtle);
  color: var(--muted);
}

.organization-member-count {
  color: var(--muted);
  font-size: var(--text-sm);
}

.organization-form {
  display: grid;
  grid-template-columns: minmax(0, 1.4fr) minmax(0, 0.9fr) minmax(0, 0.9fr) auto;
  align-items: end;
  gap: 0.85rem;
}

.organization-form .field {
  min-width: 0;
}

.organization-form label,
.member-role span {
  color: var(--text-soft);
  font-size: var(--text-xs);
  font-weight: 600;
}

.organization-form input,
.organization-form select,
.member-role select {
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

.organization-form input:focus,
.organization-form select:focus,
.member-role select:focus {
  border-color: var(--brand-300);
  box-shadow: 0 0 0 4px rgb(20 184 166 / 12%);
}

.member-list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.member-list li {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.9rem 0;
  border-bottom: 1px solid var(--border);
}

.member-identity {
  min-width: 0;
}

.member-identity strong,
.member-identity p {
  overflow-wrap: anywhere;
}

.member-identity p {
  margin: 0.2rem 0 0;
  font-size: var(--text-sm);
}

.member-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: end;
  gap: 0.6rem;
}

.member-role {
  display: grid;
  gap: 0.3rem;
  min-width: 8rem;
}

.member-form {
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
  margin-top: 0.5rem;
  padding-top: 1.25rem;
  border-top: 1px solid var(--border);
}

.member-form .field {
  display: grid;
  gap: 0.3rem;
}

.member-form label {
  display: block;
}

.form-success {
  margin: 0;
  color: var(--ok);
  font-size: var(--text-sm);
}

.detail-facts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr));
  gap: 0.75rem;
  margin: 0;
}

.detail-facts div {
  display: grid;
  gap: 0.25rem;
  padding: 0.75rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
}

.detail-facts dt {
  color: var(--muted);
  font-size: var(--text-xs);
}

.detail-facts dd {
  margin: 0;
  overflow-wrap: anywhere;
  font-size: var(--text-sm);
  font-weight: 700;
}

.status-form {
  grid-template-columns: minmax(12rem, 0.7fr) minmax(0, 1.3fr) auto;
  margin-top: 1rem;
}

.status-form .field,
.transfer-decision .field {
  display: grid;
  gap: 0.3rem;
}

.status-form textarea,
.transfer-decision textarea {
  width: 100%;
  min-height: 46px;
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  font: inherit;
  resize: vertical;
}

.transfer-card {
  display: grid;
  gap: 0.75rem;
  margin-top: 0.75rem;
  padding: 1rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
}

.transfer-card__head {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
}

.transfer-card__head p {
  margin: 0.25rem 0 0;
  color: var(--muted);
  font-size: var(--text-xs);
}

.transfer-status {
  color: var(--brand-700);
  font-size: var(--text-xs);
  font-weight: 700;
}

.transfer-decision {
  display: grid;
  gap: 0.65rem;
  padding-top: 0.75rem;
  border-top: 1px solid var(--border);
}

.transfer-submit-form {
  grid-template-columns: minmax(12rem, 1fr) minmax(12rem, 1fr) auto;
  margin: 1rem 0;
  align-items: end;
}

.transfer-submit-form .field {
  display: grid;
  gap: 0.3rem;
}

.transfer-loading {
  color: var(--muted);
  font-size: var(--text-sm);
}

.organization-event-list {
  display: grid;
  gap: 0.6rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.organization-event-list li {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.85rem 0;
  border-bottom: 1px solid var(--border);
}

.organization-event-list li:last-child {
  border-bottom: 0;
}

.organization-event-list p {
  margin: 0.25rem 0 0;
  color: var(--muted);
  font-size: var(--text-xs);
}

.organization-event-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 0.5rem;
}

@media (max-width: 620px) {
  .organization-event-list li {
    align-items: flex-start;
    flex-direction: column;
  }

  .organization-event-actions {
    justify-content: flex-start;
  }
}

.decision-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

@media (max-width: 760px) {
  .organization-form {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .member-form {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .member-form :deep(.btn) {
    grid-column: 1 / -1;
  }
}

@media (max-width: 520px) {
  .organization-form,
  .member-form {
    grid-template-columns: 1fr;
  }

  .member-list li {
    align-items: flex-start;
  }
}
</style>
