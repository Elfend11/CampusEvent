<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import PasswordInput from '@/components/ui/PasswordInput.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const organizationId = ref('')
const organizations = ref([])
const loadingOrganizations = ref(false)
const organizationsError = ref(null)
const error = ref(null)
const submitting = ref(false)

const hasAvailableOrganization = computed(() =>
  organizations.value.some((organization) => !organization.has_active_officer),
)

async function loadOrganizations() {
  loadingOrganizations.value = true
  organizationsError.value = null

  try {
    const { data } = await api.get('/check-in/officer-organizations/public')
    organizations.value = data.data ?? []

    const firstAvailable = organizations.value.find(
      (organization) => !organization.has_active_officer,
    )

    if (firstAvailable) {
      organizationId.value = String(firstAvailable.id)
    }
  } catch (err) {
    organizationsError.value =
      err.response?.data?.message ?? 'Gagal memuat daftar organisasi.'
  } finally {
    loadingOrganizations.value = false
  }
}

async function submit() {
  submitting.value = true
  error.value = null

  try {
    const result = await auth.registerOfficer({
      name: name.value,
      email: email.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
      organization_id: Number(organizationId.value),
    })

    await router.replace({
      name: 'verify-email',
      query: {
        email: result.data?.email ?? email.value,
        sent: result.data?.email_sent ? '1' : '0',
        cooldown: String(result.data?.resend_after_seconds ?? 0),
        type: 'officer',
      },
    })
  } catch (err) {
    const errors = err.response?.data?.errors

    error.value =
      errors?.email?.[0] ??
      errors?.organization_id?.[0] ??
      errors?.password?.[0] ??
      errors?.name?.[0] ??
      err.response?.data?.message ??
      (err.response?.status === 429
        ? 'Terlalu banyak percobaan. Coba lagi dalam satu menit.'
        : 'Tidak dapat mendaftar sebagai petugas. Periksa koneksi ke server.')
  } finally {
    submitting.value = false
  }
}

onMounted(loadOrganizations)
</script>

<template>
  <section class="auth-page" aria-labelledby="register-officer-title">
    <div class="auth-card auth-card--officer">
      <header class="auth-head">
        <p class="eyebrow">Akun Check-in Officer</p>
        <h1 id="register-officer-title" class="auth-head__title">Daftar sebagai Check-in Officer</h1>
        <p class="auth-head__lead">
          Pilih organisasi yang ingin Anda wakili. Pendaftaran berstatus menunggu verifikasi
          admin platform; akun belum dapat memindai tiket sebelum disetujui.
        </p>
      </header>

      <AppAlert v-if="organizationsError" variant="error" title="Daftar organisasi">
        {{ organizationsError }}
      </AppAlert>
      <AppAlert
        v-else-if="!loadingOrganizations && !hasAvailableOrganization"
        variant="warning"
        title="Belum ada organisasi tersedia"
      >
        Semua organisasi aktif sudah memiliki petugas check-in. Hubungi admin platform bila
        organisasi Anda perlu dibuka.
      </AppAlert>

      <form class="auth-form" @submit.prevent="submit">
        <div class="field">
          <label for="officer-name">Nama lengkap</label>
          <input
            id="officer-name"
            v-model.trim="name"
            type="text"
            name="name"
            autocomplete="name"
            required
          />
        </div>

        <div class="field">
          <label for="officer-email">Email</label>
          <input
            id="officer-email"
            v-model.trim="email"
            type="email"
            name="email"
            autocomplete="email"
            placeholder="nama@kampus.ac.id"
            required
          />
        </div>

        <div class="field">
          <label for="officer-organization">Organisasi</label>
          <select
            id="officer-organization"
            v-model="organizationId"
            name="organization_id"
            :disabled="loadingOrganizations || !hasAvailableOrganization"
            required
          >
            <option value="" disabled>
              {{ loadingOrganizations ? 'Memuat organisasi…' : 'Pilih organisasi' }}
            </option>
            <option
              v-for="organization in organizations"
              :key="organization.id"
              :value="String(organization.id)"
              :disabled="organization.has_active_officer"
            >
              {{ organization.name }}
              {{ organization.has_active_officer ? ' — sudah ada petugas' : '' }}
            </option>
          </select>
        </div>

        <div class="field">
          <label for="officer-password">Password</label>
          <PasswordInput
            id="officer-password"
            v-model="password"
            name="password"
            autocomplete="new-password"
            minlength="8"
            required
          />
        </div>

        <div class="field">
          <label for="officer-password-confirmation">Konfirmasi password</label>
          <PasswordInput
            id="officer-password-confirmation"
            v-model="passwordConfirmation"
            name="password_confirmation"
            autocomplete="new-password"
            minlength="8"
            required
            control-label="konfirmasi password"
          />
        </div>

        <AppAlert v-if="error" variant="error" title="Pendaftaran belum dapat dikirim">
          {{ error }}
        </AppAlert>

        <AppButton
          type="submit"
          block
          :loading="submitting"
          :disabled="submitting || loadingOrganizations || !hasAvailableOrganization"
        >
          {{ submitting ? 'Memproses…' : 'Kirim pengajuan' }}
        </AppButton>
      </form>

      <p class="auth-foot">
        Sudah punya akun?
        <RouterLink :to="{ name: 'login' }">Masuk</RouterLink>
        <span aria-hidden="true"> · </span>
        <RouterLink :to="{ name: 'register' }">Pilih jenis akun lain</RouterLink>
      </p>
    </div>
  </section>
</template>

<style scoped>
.auth-card--officer {
  max-width: 30rem;
}

.auth-form :deep(.field select) {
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

.auth-form :deep(.field select:focus) {
  border-color: var(--brand-300);
  outline: none;
  box-shadow: 0 0 0 4px rgb(20 184 166 / 12%);
}
</style>
