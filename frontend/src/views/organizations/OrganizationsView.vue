<script setup>
import { onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const organizations = ref([])
const loading = ref(false)
const error = ref(null)

const form = reactive({
  name: '',
  type: 'BEM',
  status: 'ACTIVE',
})
const submitting = ref(false)
const formError = ref(null)

async function load() {
  loading.value = true
  error.value = null

  try {
    const { data } = await api.get('/organizations')
    organizations.value = data.data
  } catch (err) {
    error.value = err.response?.data?.message ?? 'Gagal memuat organisasi.'
  } finally {
    loading.value = false
  }
}

async function createOrganization() {
  submitting.value = true
  formError.value = null

  try {
    await api.post('/organizations', form)
    form.name = ''
    await load()
  } catch (err) {
    if (err.response?.status === 422) {
      formError.value = Object.values(err.response.data.errors ?? {}).flat()[0]
    } else {
      formError.value = err.response?.data?.message ?? 'Gagal membuat organisasi.'
    }
  } finally {
    submitting.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="organizations-page" aria-labelledby="organizations-title">
    <header class="organizations-head">
      <div>
        <p class="eyebrow">Manajemen</p>
        <h1 id="organizations-title">Organisasi kampus</h1>
        <p>Kelola penyelenggara yang terhubung dengan kegiatan CampusEvent.</p>
      </div>
    </header>

    <div v-if="loading" class="organization-loading" role="status" aria-label="Memuat organisasi">
      <span class="sr-only">Memuat organisasi...</span>
      <AppSkeleton v-for="item in 3" :key="item" height="76px" radius="12px" />
    </div>

    <AppAlert v-else-if="error" variant="error" title="Organisasi belum bisa dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <ul v-else-if="organizations.length" class="organization-list">
      <li v-for="organization in organizations" :key="organization.id" class="organization-row">
        <RouterLink :to="`/organizations/${organization.id}`" class="organization-row__main">
          <span class="organization-row__type">{{ organization.type }}</span>
          <span class="organization-row__name">{{ organization.name }}</span>
          <span class="organization-row__meta">
            {{ organization.members_count }} anggota
          </span>
        </RouterLink>
        <span class="organization-status" :class="`organization-status--${organization.status.toLowerCase()}`">
          {{ organization.status === 'ACTIVE' ? 'Aktif' : 'Tidak aktif' }}
        </span>
        <RouterLink :to="`/organizations/${organization.id}`" class="organization-row__action">
          Kelola
        </RouterLink>
      </li>
    </ul>

    <AppEmptyState
      v-else
      title="Belum ada organisasi"
      description="Organisasi kampus akan muncul di sini setelah terdaftar."
    />

    <section v-if="auth.hasRole('SUPER_ADMIN')" class="organization-create" aria-labelledby="organization-create-title">
      <div class="organization-create__head">
        <div>
          <p class="eyebrow">Super Admin</p>
          <h2 id="organization-create-title">Tambah organisasi</h2>
        </div>
        <p>Tambahkan penyelenggara baru agar dapat mengelola kegiatan.</p>
      </div>

      <form class="organization-form" @submit.prevent="createOrganization">
        <div class="field">
          <label for="org-name">Nama organisasi</label>
          <input id="org-name" v-model.trim="form.name" autocomplete="organization" required />
        </div>

        <div class="field">
          <label for="org-type">Jenis organisasi</label>
          <select id="org-type" v-model="form.type">
            <option value="BEM">BEM</option>
            <option value="HMPS">HMPS</option>
            <option value="UKM">UKM</option>
            <option value="FAKULTAS">Fakultas</option>
          </select>
        </div>

        <div class="field">
          <label for="org-status">Status</label>
          <select id="org-status" v-model="form.status">
            <option value="ACTIVE">Aktif</option>
            <option value="INACTIVE">Tidak aktif</option>
          </select>
        </div>

        <AppButton type="submit" :loading="submitting" :disabled="submitting">
          Tambah organisasi
        </AppButton>
      </form>

      <AppAlert v-if="formError" variant="error" title="Organisasi belum ditambahkan">
        {{ formError }}
      </AppAlert>
    </section>
  </section>
</template>

<style scoped>
.organizations-page {
  display: grid;
  gap: 1.5rem;
}

.organizations-head {
  max-width: 44rem;
}

.organizations-head h1,
.organization-create__head h2 {
  margin: 0;
  font-size: clamp(1.7rem, 3.4vw, 2.3rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.12;
}

.organizations-head p:last-child,
.organization-create__head > p {
  margin: 0.45rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.6;
}

.organization-loading {
  display: grid;
  gap: 0.65rem;
}

.organization-list {
  margin: 0;
  padding: 0;
  border-top: 1px solid var(--border);
  list-style: none;
}

.organization-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto auto;
  align-items: center;
  gap: 1.5rem;
  padding: 1rem 0.75rem;
  border-bottom: 1px solid var(--border);
}

.organization-row:hover {
  background: var(--surface);
}

.organization-row__main {
  display: grid;
  min-width: 0;
  grid-template-columns: 7rem minmax(0, 1fr);
  align-items: baseline;
  gap: 0.2rem 0.75rem;
}

.organization-row__type {
  grid-row: span 2;
  color: var(--brand-700);
  font-size: var(--text-xs);
  font-weight: 700;
}

.organization-row__name {
  overflow: hidden;
  font-size: var(--text-base);
  font-weight: 700;
  text-overflow: ellipsis;
}

.organization-row__meta {
  color: var(--muted);
  font-size: var(--text-xs);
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

.organization-row__action {
  min-height: 44px;
  display: inline-flex;
  align-items: center;
  padding: 0 0.5rem;
  color: var(--brand-700);
  font-size: var(--text-sm);
  font-weight: 700;
}

.organization-row__action:hover {
  color: var(--brand);
  text-decoration: underline;
  text-underline-offset: 0.2em;
}

.organization-create {
  display: grid;
  gap: 1.25rem;
  margin-top: 1rem;
  padding: clamp(1.25rem, 3vw, 1.75rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
}

.organization-create__head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.5rem 1.5rem;
}

.organization-create__head h2 {
  font-size: var(--text-xl);
}

.organization-create__head > p {
  max-width: 24rem;
  margin: 0;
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

.organization-form label {
  color: var(--text-soft);
  font-size: var(--text-xs);
  font-weight: 600;
}

.organization-form input,
.organization-form select {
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
.organization-form select:focus {
  border-color: var(--brand-300);
  box-shadow: 0 0 0 4px rgb(20 184 166 / 12%);
}

@media (max-width: 760px) {
  .organization-form {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 520px) {
  .organization-row {
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 0.5rem 0.8rem;
  }

  .organization-row__main {
    grid-column: 1 / -1;
    grid-template-columns: minmax(0, 1fr);
  }

  .organization-row__type {
    grid-row: auto;
  }

  .organization-status {
    justify-self: start;
  }

  .organization-form {
    grid-template-columns: 1fr;
  }
}
</style>
