<script setup>
import { onMounted, ref } from 'vue'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { formatDateTime } from '@/utils/format'

const profile = ref(null)
const loading = ref(false)
const error = ref(null)

const roleLabels = {
  STUDENT: 'Mahasiswa',
  SUPER_ADMIN: 'Super Admin',
  ORGANIZATION_ADMIN: 'Admin Organisasi',
  CHECK_IN_OFFICER: 'Check-in Officer',
}

async function loadProfile() {
  loading.value = true
  error.value = null

  try {
    const { data } = await api.get('/profile')
    profile.value = data.data
  } catch (requestError) {
    error.value = requestError.response?.data?.message ?? 'Gagal memuat profil akun.'
  } finally {
    loading.value = false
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
</style>
