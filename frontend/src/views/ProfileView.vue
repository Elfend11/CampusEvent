<script setup>
import { onMounted, reactive, ref } from 'vue'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import PasswordInput from '@/components/ui/PasswordInput.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { formatDateTime } from '@/utils/format'

const auth = useAuthStore()

const profile = ref(null)
const loading = ref(false)
const error = ref(null)
const saving = ref(false)
const notice = ref(null)
const formError = ref(null)
const form = reactive({
  name: '',
  current_password: '',
  password: '',
})

const roleLabels = {
  STUDENT: 'Mahasiswa',
  SUPER_ADMIN: 'Super Admin',
  ORGANIZATION_ADMIN: 'Admin Organisasi',
}

async function loadProfile() {
  loading.value = true
  error.value = null

  try {
    const { data } = await api.get('/profile')
    profile.value = data.data
    form.name = data.data.name ?? ''
  } catch (requestError) {
    error.value = requestError.response?.data?.message ?? 'Gagal memuat profil akun.'
  } finally {
    loading.value = false
  }
}

async function saveProfile() {
  saving.value = true
  notice.value = null
  formError.value = null

  const payload = { name: form.name }

  if (form.password) {
    payload.password = form.password
    payload.current_password = form.current_password
  }

  const passwordChanged = Boolean(form.password)

  try {
    profile.value = await auth.updateProfile(payload)
    form.current_password = ''
    form.password = ''
    notice.value = passwordChanged
      ? 'Profil dan password berhasil diperbarui.'
      : 'Profil berhasil diperbarui.'
  } catch (requestError) {
    formError.value =
      requestError.response?.data?.message ??
      Object.values(requestError.response?.data?.errors ?? {}).flat()[0] ??
      'Profil tidak dapat diperbarui.'
  } finally {
    saving.value = false
  }
}

onMounted(loadProfile)
</script>

<template>
  <section class="profile-page" aria-labelledby="profile-title">
    <header class="page-intro">
      <p class="eyebrow">Akun</p>
      <h1 id="profile-title" class="page-intro__title">Akun Saya</h1>
      <p class="page-intro__description">Informasi akun yang sedang Anda gunakan.</p>
    </header>

    <AppSkeleton v-if="loading" height="16rem" radius="var(--radius-xl)" />

    <AppAlert v-else-if="error" variant="error" title="Profil tidak dapat dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="loadProfile">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <section v-else-if="profile" class="profile-card" aria-label="Informasi akun">
      <div class="profile-card__identity">
        <span class="profile-avatar" aria-hidden="true">
          {{ profile.name?.trim()?.charAt(0)?.toUpperCase() ?? 'A' }}
        </span>
        <div>
          <h2>{{ profile.name }}</h2>
          <p>{{ profile.email }}</p>
        </div>
      </div>

      <dl class="profile-details">
        <div>
          <dt>Nama</dt>
          <dd>{{ profile.name }}</dd>
        </div>
        <div>
          <dt>Email</dt>
          <dd>{{ profile.email }}</dd>
        </div>
        <div>
          <dt>Role</dt>
          <dd class="profile-roles">
            <AppBadge v-for="role in profile.roles ?? []" :key="role" tone="neutral">
              {{ roleLabels[role] ?? role }}
            </AppBadge>
          </dd>
        </div>
        <div>
          <dt>Terdaftar</dt>
          <dd>{{ formatDateTime(profile.created_at) }}</dd>
        </div>
      </dl>

      <form class="profile-form" @submit.prevent="saveProfile">
        <div>
          <h2>Pengaturan akun</h2>
          <p>Nama dapat diperbarui. Perubahan email tidak tersedia sampai alur OTP D-10 diaktifkan.</p>
        </div>

        <AppAlert v-if="notice" variant="success">{{ notice }}</AppAlert>
        <AppAlert v-if="formError" variant="error">{{ formError }}</AppAlert>

        <div class="field">
          <label for="profile-name">Nama</label>
          <input id="profile-name" v-model.trim="form.name" required maxlength="255" />
        </div>

        <div class="field">
          <label for="profile-email">Email</label>
          <input id="profile-email" :value="profile.email" type="email" disabled />
          <small>Email tidak dapat diubah langsung.</small>
        </div>

        <div class="field">
          <label for="profile-password">Password baru (opsional)</label>
          <PasswordInput id="profile-password" v-model="form.password" autocomplete="new-password" />
        </div>

        <div v-if="form.password" class="field">
          <label for="profile-current-password">Password saat ini</label>
          <PasswordInput
            id="profile-current-password"
            v-model="form.current_password"
            autocomplete="current-password"
            required
          />
        </div>

        <AppButton type="submit" :loading="saving" :disabled="saving">
          Simpan perubahan
        </AppButton>
      </form>
    </section>
  </section>
</template>

<style scoped>
.profile-page {
  width: min(100% - 2rem, 52rem);
  margin: 0 auto;
  padding: clamp(1.5rem, 4vw, 2.5rem) 0;
}

.page-intro {
  margin-bottom: 1.5rem;
}

.page-intro__title {
  margin: 0.25rem 0 0;
  color: var(--text);
  font-size: clamp(1.7rem, 4vw, 2.25rem);
  line-height: 1.15;
}

.page-intro__description {
  margin: 0.65rem 0 0;
  color: var(--muted);
}

.profile-card {
  padding: clamp(1.25rem, 4vw, 2rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-sm);
}

.profile-card__identity {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding-bottom: 1.5rem;
  border-bottom: 1px solid var(--border);
}

.profile-card__identity h2 {
  margin: 0;
  font-size: 1.25rem;
}

.profile-card__identity p {
  margin: 0.3rem 0 0;
  color: var(--muted);
}

.profile-avatar {
  display: grid;
  width: 3.5rem;
  height: 3.5rem;
  flex: 0 0 auto;
  place-items: center;
  border-radius: 50%;
  background: var(--brand-50);
  color: var(--brand-700);
  font-size: 1.35rem;
  font-weight: 700;
}

.profile-details {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr));
  gap: 1.25rem;
  margin: 0;
  padding-top: 1.5rem;
}

.profile-details dt {
  margin-bottom: 0.4rem;
  color: var(--muted);
  font-size: var(--text-sm);
}

.profile-details dd {
  margin: 0;
  color: var(--text);
  font-weight: 600;
  overflow-wrap: anywhere;
}

.profile-roles {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.profile-form {
  display: grid;
  gap: 1rem;
  margin-top: 1.5rem;
  padding-top: 1.5rem;
  border-top: 1px solid var(--border);
}

.profile-form h2 {
  margin: 0;
}

.profile-form h2 + p {
  margin: 0.35rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
}

.profile-form .field {
  display: grid;
  gap: 0.45rem;
}

.profile-form label {
  font-size: var(--text-sm);
  font-weight: 700;
}

.profile-form input {
  width: 100%;
  min-height: 44px;
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  background: var(--surface);
  color: var(--text);
}

.profile-form input:disabled {
  background: var(--bg-subtle);
  color: var(--muted);
}

.profile-form small {
  color: var(--muted);
  font-size: var(--text-xs);
}
</style>
