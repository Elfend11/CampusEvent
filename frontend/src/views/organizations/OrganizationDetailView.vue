<script setup>
import { onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'

const route = useRoute()
const organizationId = route.params.id

const organization = ref(null)
const loading = ref(false)
const error = ref(null)

const form = reactive({ name: '', type: '', status: 'ACTIVE' })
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
    form.status = data.data.status
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Gagal memuat organisasi.'
  } finally {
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

onMounted(load)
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

        <form class="organization-form organization-form--detail" @submit.prevent="save">
          <div class="field">
            <label for="detail-name">Nama</label>
            <input id="detail-name" v-model.trim="form.name" required />
          </div>

          <div class="field">
            <label for="detail-type">Tipe</label>
            <input id="detail-type" v-model.trim="form.type" required />
          </div>

          <div class="field">
            <label for="detail-status">Status</label>
            <select id="detail-status" v-model="form.status">
              <option value="ACTIVE">Aktif</option>
              <option value="INACTIVE">Tidak aktif</option>
            </select>
          </div>

          <AppButton type="submit" :loading="saving" :disabled="saving">Simpan perubahan</AppButton>
        </form>

        <AppAlert v-if="saveError" variant="error" title="Perubahan belum tersimpan">
          {{ saveError }}
        </AppAlert>
        <p v-if="saveMessage" class="form-success" role="status">{{ saveMessage }}</p>
      </section>

      <section class="organization-panel" aria-labelledby="organization-members-title">
        <header class="organization-panel__head">
          <div>
            <p class="eyebrow">Tim penyelenggara</p>
            <h2 id="organization-members-title">Anggota</h2>
          </div>
          <span class="organization-member-count">{{ organization.members?.length ?? 0 }} anggota</span>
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
