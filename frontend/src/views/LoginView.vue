<script setup>
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import PasswordInput from '@/components/ui/PasswordInput.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const error = ref(null)
const notice = ref(
  route.query.verified === '1'
    ? route.query.type === 'officer'
      ? 'Email berhasil diverifikasi. Pendaftaran Check-in Officer Anda menunggu verifikasi admin platform.'
      : 'Email berhasil diverifikasi. Silakan login.'
    : null,
)
const unverifiedEmail = ref(null)
const submitting = ref(false)

function defaultRoute(user) {
  const roles = user?.roles ?? []
  const officerOnly =
    roles.includes('CHECK_IN_OFFICER') &&
    !roles.some((role) => ['SUPER_ADMIN', 'ORGANIZATION_ADMIN'].includes(role))

  return officerOnly ? '/officer' : '/dashboard'
}

async function submit() {
  submitting.value = true
  error.value = null
  unverifiedEmail.value = null

  try {
    const user = await auth.login({ email: email.value, password: password.value })

    const redirect =
      typeof route.query.redirect === 'string' ? route.query.redirect : defaultRoute(user)
    await router.replace(redirect)
  } catch (err) {
    const code = err.response?.data?.code

    if (err.response?.status === 403 && code === 'EMAIL_UNVERIFIED') {
      unverifiedEmail.value = email.value
      error.value = err.response.data?.message ?? 'Email belum diverifikasi.'
    } else if (
      err.response?.status === 403 &&
      ['CIO_PENDING', 'CIO_REJECTED', 'CIO_DISABLED'].includes(code)
    ) {
      error.value = err.response.data?.message ?? 'Akun petugas check-in belum dapat digunakan.'
    } else if (err.response?.status === 422) {
      error.value = err.response.data?.errors?.email?.[0] ?? 'Email atau password tidak sesuai.'
    } else if (err.response?.status === 429) {
      error.value = 'Terlalu banyak percobaan. Coba lagi dalam satu menit.'
    } else {
      error.value = 'Tidak dapat masuk. Periksa koneksi ke server.'
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section class="auth-page" aria-labelledby="login-title">
    <div class="auth-card">
      <header class="auth-head">
        <p class="eyebrow">Akun kampus</p>
        <h1 id="login-title" class="auth-head__title">Masuk</h1>
        <p class="auth-head__lead">
          Gunakan akun kampus Anda untuk mengakses CampusEvent.
        </p>
      </header>

      <AppAlert v-if="notice" variant="success" class="auth-notice">{{ notice }}</AppAlert>

      <form class="auth-form" @submit.prevent="submit">
        <div class="field">
          <label for="email">Email</label>
          <input
            id="email"
            v-model.trim="email"
            type="email"
            name="email"
            autocomplete="email"
            placeholder="nama@kampus.ac.id"
            required
          />
        </div>

        <div class="field">
          <label for="password">Password</label>
          <PasswordInput
            id="password"
            v-model="password"
            name="password"
            autocomplete="current-password"
            placeholder="Masukkan password"
            required
          />
        </div>

        <AppAlert v-if="error" variant="error" title="Tidak dapat masuk">
          {{ error }}
          <template v-if="unverifiedEmail" #actions>
            <AppButton
              size="sm"
              variant="secondary"
              :to="{ name: 'verify-email', query: { email: unverifiedEmail, sent: '0' } }"
            >
              Verifikasi email
            </AppButton>
          </template>
        </AppAlert>

        <AppButton type="submit" block :loading="submitting" :disabled="submitting">
          {{ submitting ? 'Memproses…' : 'Masuk' }}
        </AppButton>
      </form>

      <p class="auth-foot">
        Belum punya akun?
        <RouterLink :to="{ name: 'register-student' }">Daftar sebagai Mahasiswa</RouterLink>
        <span aria-hidden="true"> · </span>
        <RouterLink :to="{ name: 'register-officer' }">Daftar sebagai Check-in Officer</RouterLink>
      </p>
    </div>
  </section>
</template>

<style scoped>
.auth-page {
  display: flex;
  min-height: min(70vh, 36rem);
  align-items: center;
  justify-content: center;
  padding: 1rem 0;
}

.auth-card {
  width: 100%;
  max-width: 26rem;
  margin: 0;
  padding: clamp(1.5rem, 4vw, 2.2rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-md);
}

.auth-head {
  margin-bottom: 1.25rem;
}

.auth-head__title {
  margin: 0;
  font-size: clamp(1.6rem, 3.4vw, 2rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tighter);
  line-height: 1.1;
}

.auth-head__lead {
  margin: 0.4rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.6;
}

.auth-notice {
  margin-bottom: 1rem;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
  margin-top: 0;
}

.auth-form :deep(.field) {
  min-width: 0;
}

.auth-form :deep(.field label) {
  color: var(--text-soft);
  font-size: var(--text-xs);
  font-weight: 600;
}

.auth-form :deep(.field input) {
  width: 100%;
  min-height: 46px;
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: var(--text-sm);
  transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
}

.auth-form :deep(.field input:focus) {
  border-color: var(--brand-300);
  outline: none;
  box-shadow: 0 0 0 4px rgb(20 184 166 / 12%);
}

.auth-foot {
  margin: 1.25rem 0 0;
  padding-top: 1rem;
  border-top: 1px solid var(--border);
  color: var(--muted);
  font-size: var(--text-sm);
  text-align: center;
}

.auth-foot a {
  color: var(--brand-700);
  font-weight: 600;
}

.auth-foot a:hover {
  color: var(--brand);
}
</style>
