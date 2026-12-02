<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppButton from '@/components/ui/AppButton.vue'
import PasswordInput from '@/components/ui/PasswordInput.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const error = ref(null)
const submitting = ref(false)

async function submit() {
  submitting.value = true
  error.value = null

  try {
    const result = await auth.register({
      name: name.value,
      email: email.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    })

    await router.replace({
      name: 'verify-email',
      query: {
        email: result.data?.email ?? email.value,
        sent: result.data?.email_sent ? '1' : '0',
        cooldown: String(result.data?.resend_after_seconds ?? 0),
      },
    })
  } catch (err) {
    const errors = err.response?.data?.errors

    error.value =
      errors?.email?.[0] ??
      errors?.password?.[0] ??
      errors?.name?.[0] ??
      (err.response?.status === 429
        ? 'Terlalu banyak percobaan. Coba lagi dalam satu menit.'
        : 'Tidak dapat membuat akun. Periksa koneksi ke server.')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section class="auth-page" aria-labelledby="register-title">
    <div class="auth-card">
      <header class="auth-head">
        <p class="eyebrow">Akun mahasiswa</p>
        <h1 id="register-title" class="auth-head__title">Buat akun mahasiswa</h1>
        <p class="auth-head__lead">
          Daftar dengan email aktif untuk menerima kode verifikasi dan menyimpan tiket digital.
        </p>
      </header>

      <form class="auth-form" @submit.prevent="submit">
        <div class="field">
          <label for="name">Nama lengkap</label>
          <input
            id="name"
            v-model.trim="name"
            type="text"
            name="name"
            autocomplete="name"
            required
          />
        </div>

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
            autocomplete="new-password"
            minlength="8"
            required
          />
        </div>

        <div class="field">
          <label for="password-confirmation">Konfirmasi password</label>
          <PasswordInput
            id="password-confirmation"
            v-model="passwordConfirmation"
            name="password_confirmation"
            autocomplete="new-password"
            minlength="8"
            required
            control-label="konfirmasi password"
          />
        </div>

        <AppAlert v-if="error" variant="error" title="Akun belum dapat dibuat">
          {{ error }}
        </AppAlert>

        <AppButton type="submit" block :loading="submitting" :disabled="submitting">
          {{ submitting ? 'Memproses…' : 'Daftar akun' }}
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
