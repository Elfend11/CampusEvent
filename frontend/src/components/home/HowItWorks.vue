<script setup>
const steps = [
  {
    title: 'Pilih agenda',
    description: 'Cari kegiatan berdasarkan kategori, kata kunci, atau lokasi.',
  },
  {
    title: 'Selesaikan pendaftaran',
    description: 'Ikuti alur pendaftaran dan simulasi pembayaran jika event berbayar.',
  },
  {
    title: 'Tunjukkan tiket QR',
    description: 'Buka tiket digital dari akunmu saat petugas memeriksa kehadiran.',
  },
]
</script>

<template>
  <section class="journey" aria-labelledby="journey-title">
    <div class="journey__inner">
      <header class="journey__head">
        <p class="eyebrow">Untuk peserta</p>
        <h2 id="journey-title" class="journey__title">Dari agenda kampus ke pintu masuk</h2>
        <p class="journey__lead">
          Informasi event, pendaftaran, dan tiket digital berada dalam satu alur.
        </p>
      </header>

      <ol class="journey__steps">
        <li v-for="step in steps" :key="step.title" class="journey-step">
          <h3 class="journey-step__title">{{ step.title }}</h3>
          <p class="journey-step__description">{{ step.description }}</p>
        </li>
      </ol>
    </div>
  </section>
</template>

<style scoped>
.journey {
  margin-top: clamp(3rem, 6vw, 5rem);
  border-block: 1px solid var(--border);
  background: var(--surface);
}

.journey__inner {
  display: grid;
  max-width: var(--container);
  grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.4fr);
  gap: clamp(2rem, 5vw, 4rem);
  align-items: center;
  margin: 0 auto;
  padding: clamp(2.5rem, 5vw, 4rem) clamp(1rem, 4vw, 2rem);
}

.journey__title {
  margin: 0;
  font-size: clamp(1.6rem, 2.8vw, 2.15rem);
  font-weight: 800;
  letter-spacing: var(--tracking-tight);
  line-height: 1.18;
}

.journey__lead {
  max-width: 30rem;
  margin: 0.6rem 0 0;
  color: var(--muted);
  font-size: var(--text-sm);
  line-height: 1.65;
}

.journey__steps {
  display: grid;
  grid-template-columns: 1.15fr 1fr 0.95fr;
  gap: clamp(1rem, 2.2vw, 1.75rem);
  margin: 0;
  padding: 0;
  list-style: none;
}

.journey-step {
  min-width: 0;
  padding-top: 0.85rem;
  border-top: 1px solid var(--border-strong);
}

.journey-step:first-child {
  border-top: 2px solid var(--brand);
}

.journey-step__title {
  margin: 0;
  font-size: var(--text-base);
  font-weight: 700;
  letter-spacing: var(--tracking-tight);
}

.journey-step__description {
  margin: 0.35rem 0 0;
  color: var(--muted);
  font-size: 0.8rem;
  line-height: 1.55;
}

@media (max-width: 900px) {
  .journey__inner {
    grid-template-columns: 1fr;
    gap: 2rem;
  }
}

@media (max-width: 640px) {
  .journey__steps {
    grid-template-columns: 1fr;
    gap: 1.1rem;
  }

  .journey-step {
    display: grid;
    grid-template-columns: minmax(9rem, 0.7fr) 1fr;
    gap: 1rem;
    padding-top: 0.7rem;
  }

  .journey-step__description {
    margin: 0;
  }
}
</style>
