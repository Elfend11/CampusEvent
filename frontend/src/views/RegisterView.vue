<script setup>
import { RouterLink } from 'vue-router'

import AppButton from '@/components/ui/AppButton.vue'
</script>

<template>
  <section class="auth-page register-page" aria-labelledby="register-title">
    <div class="register-card">
      <header class="auth-head">
        <p class="eyebrow">Akun kampus</p>
        <h1 id="register-title" class="auth-head__title">Daftar akun</h1>
        <p class="auth-head__lead">
          Pilih jenis akun yang sesuai. Mahasiswa dapat mendaftar event, sedangkan Check-in
          Officer membantu validasi tiket di lapangan setelah diverifikasi admin.
        </p>
      </header>

      <div class="register-options">
        <article class="register-option">
          <span class="register-option__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 3 2 8l10 5 10-5-10-5Z" />
              <path d="M6 10v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5" />
              <path d="M22 8v6" />
            </svg>
          </span>
          <div class="register-option__body">
            <h2>Mahasiswa</h2>
            <p>
              Daftar event kampus, simpan tiket digital, dan kelola registrasi dalam satu akun.
            </p>
          </div>
          <AppButton :to="{ name: 'register-student' }" block>Daftar sebagai Mahasiswa</AppButton>
        </article>

        <article class="register-option register-option--officer">
          <span class="register-option__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 3 4 6v6c0 4.4 3.4 7.6 8 9 4.6-1.4 8-4.6 8-9V6l-8-3Z" />
              <path d="m9 12 2 2 4-4" />
            </svg>
          </span>
          <div class="register-option__body">
            <h2>Check-in Officer</h2>
            <p>
              Ajukan diri sebagai petugas validasi tiket untuk satu organisasi. Akun aktif
              setelah disetujui admin platform.
            </p>
          </div>
          <AppButton :to="{ name: 'register-officer' }" variant="secondary" block>
            Daftar sebagai Check-in Officer
          </AppButton>
        </article>
      </div>

      <p class="auth-foot">
        Sudah punya akun?
        <RouterLink :to="{ name: 'login' }">Masuk</RouterLink>
      </p>
    </div>
  </section>
</template>

<style scoped>
.register-page {
  align-items: flex-start;
}

.register-card {
  width: 100%;
  max-width: 52rem;
  margin: 0 auto;
  padding: clamp(1.5rem, 4vw, 2.2rem);
  border: 1px solid var(--border);
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow-md);
}

.register-options {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr));
  gap: 1rem;
  margin-top: 1.5rem;
}

.register-option {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
  padding: 1.25rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--bg-subtle);
}

.register-option--officer {
  border-color: var(--brand-200);
  background: var(--brand-50);
}

.register-option__icon {
  display: grid;
  width: 2.6rem;
  height: 2.6rem;
  place-items: center;
  border-radius: var(--radius-md);
  background: var(--surface);
  color: var(--brand-700);
  box-shadow: var(--shadow-xs);
}

.register-option__body {
  flex: 1;
}

.register-option__body h2 {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 700;
}

.register-option__body p {
  margin: 0.35rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.6;
}
</style>
