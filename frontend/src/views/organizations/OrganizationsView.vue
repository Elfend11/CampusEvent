<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'

import AppAlert from '@/components/ui/AppAlert.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { formatDateTime } from '@/utils/format'

const route = useRoute()
const auth = useAuthStore()
const organizations = ref([])
const applications = ref([])
const selectedApplication = ref(null)
const activeFilter = ref(route.query.tab === 'pending' ? 'pending' : 'all')
const search = ref('')
const reason = ref('')
const loading = ref(false)
const deciding = ref(false)
const detailLoading = ref(false)
const error = ref(null)
const actionError = ref(null)
const successMessage = ref(null)

const isAdmin = computed(() => auth.hasRole('SUPER_ADMIN'))

const filters = computed(() => isAdmin.value
  ? [
      { key: 'all', label: 'Semua' },
      { key: 'pending', label: 'Menunggu Persetujuan' },
      { key: 'ACTIVE', label: 'Aktif' },
      { key: 'INACTIVE', label: 'Nonaktif' },
      { key: 'SUSPENDED', label: 'Ditangguhkan' },
      { key: 'REJECTED', label: 'Ditolak' },
    ]
  : [
      { key: 'all', label: 'Semua' },
      { key: 'ACTIVE', label: 'Aktif' },
      { key: 'INACTIVE', label: 'Nonaktif' },
      { key: 'SUSPENDED', label: 'Ditangguhkan' },
    ])

const items = computed(() => {
  const organizationItems = organizations.value.map((organization) => ({
    key: `organization-${organization.id}`,
    kind: 'organization',
    id: organization.id,
    name: organization.name,
    type: organization.type,
    status: organization.status,
    institution: '',
    cio: organization.cio?.name ?? '-',
    date: organization.created_at,
  }))

  const applicationItems = isAdmin.value
    ? applications.value
        .filter((application) => application.status !== 'APPROVED')
        .map((application) => ({
        key: `application-${application.id}`,
        kind: 'application',
        id: application.id,
        name: application.name,
        type: application.type,
        status: application.status,
        institution: application.institution,
        cio: application.representative_name,
        date: application.created_at,
      }))
    : []

  return [...applicationItems, ...organizationItems]
})

const filteredItems = computed(() => {
  const term = search.value.trim().toLowerCase()

  return items.value.filter((item) => {
    const matchesFilter =
      activeFilter.value === 'all'
      || (activeFilter.value === 'pending' && item.kind === 'application' && item.status === 'PENDING')
      || item.status === activeFilter.value

    const matchesSearch =
      !term
      || item.name?.toLowerCase().includes(term)
      || item.type?.toLowerCase().includes(term)
      || item.institution?.toLowerCase().includes(term)
      || item.cio?.toLowerCase().includes(term)

    return matchesFilter && matchesSearch
  })
})

function firstError(responseError) {
  return Object.values(responseError.response?.data?.errors ?? {}).flat()[0]
    ?? responseError.response?.data?.message
    ?? 'Permintaan belum dapat diproses.'
}

async function load() {
  loading.value = true
  error.value = null

  try {
    const requests = [api.get('/organizations')]

    if (isAdmin.value) {
      requests.push(api.get('/admin/organization-applications'))
    }

    const responses = await Promise.all(requests)
    organizations.value = responses[0].data.data ?? []
    applications.value = isAdmin.value
      ? (responses[1].data.data ?? [])
      : []
  } catch (responseError) {
    error.value = firstError(responseError)
  } finally {
    loading.value = false
  }
}

async function openApplication(application) {
  detailLoading.value = true
  actionError.value = null
  successMessage.value = null

  try {
    const { data } = await api.get(`/admin/organization-applications/${application.id}`)
    selectedApplication.value = data.data
    reason.value = ''
  } catch (responseError) {
    actionError.value = firstError(responseError)
  } finally {
    detailLoading.value = false
  }
}

async function decide(decision) {
  if (!selectedApplication.value) return

  deciding.value = true
  actionError.value = null
  successMessage.value = null

  try {
    const { data } = await api.post(
      `/admin/organization-applications/${selectedApplication.value.id}/${decision}`,
      { reason: reason.value },
    )
    selectedApplication.value = data.data
    successMessage.value = decision === 'approve'
      ? 'Pengajuan disetujui dan organisasi dibuat dengan pemohon sebagai CIO pertama.'
      : 'Pengajuan ditolak. Alasan keputusan disimpan.'
    await load()
  } catch (responseError) {
    actionError.value = firstError(responseError)
  } finally {
    deciding.value = false
  }
}

function statusLabel(status) {
  return {
    PENDING: 'Menunggu Persetujuan',
    ACTIVE: 'Aktif',
    INACTIVE: 'Nonaktif',
    SUSPENDED: 'Ditangguhkan',
    APPROVED: 'Disetujui',
    REJECTED: 'Ditolak',
  }[status] ?? status
}

function statusTone(status) {
  return {
    PENDING: 'amber',
    ACTIVE: 'green',
    INACTIVE: 'neutral',
    SUSPENDED: 'red',
    APPROVED: 'green',
    REJECTED: 'red',
  }[status] ?? 'neutral'
}

onMounted(load)
</script>

<template>
  <section class="management-page" aria-labelledby="management-title">
    <header class="management-head">
      <div>
        <p class="eyebrow">Administrasi</p>
        <h1 id="management-title">{{ isAdmin ? 'Manajemen Organisasi' : 'Organisasi Saya' }}</h1>
        <p>Kelola organisasi dan pengajuan dalam satu daftar.</p>
      </div>
      <AppButton size="sm" variant="secondary" :disabled="loading" @click="load">
        Muat ulang
      </AppButton>
    </header>

    <AppAlert v-if="error" variant="error" title="Data belum dapat dimuat">
      {{ error }}
      <template #actions>
        <AppButton size="sm" variant="secondary" @click="load">Coba lagi</AppButton>
      </template>
    </AppAlert>

    <AppAlert v-if="successMessage" variant="success">{{ successMessage }}</AppAlert>

    <div class="management-toolbar">
      <label class="search-field" for="organization-search">
        <span class="sr-only">Cari organisasi atau pengajuan</span>
        <input
          id="organization-search"
          v-model="search"
          type="search"
          placeholder="Cari nama, jenis, institusi, atau pemohon"
        />
      </label>

      <div
        class="filter-tabs"
        :class="{ 'filter-tabs--cio': !isAdmin }"
        role="tablist"
        aria-label="Filter organisasi"
      >
        <button
          v-for="filter in filters"
          :key="filter.key"
          type="button"
          role="tab"
          :aria-selected="activeFilter === filter.key"
          :class="{ active: activeFilter === filter.key }"
          @click="activeFilter = filter.key"
        >
          {{ filter.label }}
        </button>
      </div>
    </div>

    <div
      class="management-layout"
      :class="{ 'management-layout--single': !isAdmin }"
    >
      <section class="record-panel" aria-label="Daftar organisasi dan pengajuan">
        <div v-if="loading" class="record-loading">
          <AppSkeleton v-for="item in 4" :key="item" height="92px" radius="12px" />
        </div>

        <AppEmptyState
          v-else-if="!filteredItems.length"
          title="Tidak ada data"
          description="Coba ubah pencarian atau filter."
        />

        <ul v-else class="record-list">
          <li v-for="item in filteredItems" :key="item.key" class="record-row">
            <button
              v-if="item.kind === 'application'"
              type="button"
              class="record-main"
              @click="openApplication(item)"
            >
              <span class="record-kind">Pengajuan</span>
              <strong>{{ item.name }}</strong>
              <span class="record-meta">
                {{ item.type === 'FORMAL' ? 'Formal' : 'Community' }}
                <template v-if="item.institution"> · {{ item.institution }}</template>
                · {{ item.cio }}
              </span>
            </button>
            <RouterLink v-else :to="`/organizations/${item.id}`" class="record-main">
              <span class="record-kind">Organisasi</span>
              <strong>{{ item.name }}</strong>
              <span class="record-meta">{{ item.type }} · CIO {{ item.cio }}</span>
            </RouterLink>

            <div class="record-side">
              <AppBadge :tone="statusTone(item.status)" size="sm" dot>
                {{ statusLabel(item.status) }}
              </AppBadge>
              <span class="record-date">{{ formatDateTime(item.date) }}</span>
            </div>

            <RouterLink
              v-if="item.kind === 'organization'"
              :to="`/organizations/${item.id}`"
              class="record-action"
            >
              Buka detail
            </RouterLink>
            <button
              v-else
              type="button"
              class="record-action"
              @click="openApplication(item)"
            >
              Tinjau
            </button>
          </li>
        </ul>
      </section>

      <aside v-if="isAdmin" class="application-panel" aria-label="Detail pengajuan">
        <div v-if="detailLoading" class="record-loading">
          <AppSkeleton height="40px" width="70%" />
          <AppSkeleton height="220px" radius="12px" />
        </div>
        <AppAlert v-else-if="actionError" variant="error">{{ actionError }}</AppAlert>
        <AppEmptyState
          v-else-if="!selectedApplication"
          title="Pilih pengajuan"
          description="Tinjau metadata dan keputusan Admin di panel ini."
        />
        <template v-else>
          <div class="application-head">
            <div>
              <p class="eyebrow">{{ selectedApplication.type }}</p>
              <h2>{{ selectedApplication.name }}</h2>
            </div>
            <AppBadge :tone="statusTone(selectedApplication.status)" size="sm" dot>
              {{ statusLabel(selectedApplication.status) }}
            </AppBadge>
          </div>

          <dl class="application-details">
            <div><dt>Kategori</dt><dd>{{ selectedApplication.category }}</dd></div>
            <div><dt>Deskripsi</dt><dd>{{ selectedApplication.description }}</dd></div>
            <div><dt>Institusi</dt><dd>{{ selectedApplication.institution || 'Tidak wajib' }}</dd></div>
            <div><dt>Perwakilan</dt><dd>{{ selectedApplication.representative_name }}</dd></div>
            <div><dt>Jabatan</dt><dd>{{ selectedApplication.representative_position }}</dd></div>
            <div><dt>Email</dt><dd>{{ selectedApplication.representative_email || '-' }}</dd></div>
            <div><dt>Kontak</dt><dd>{{ selectedApplication.representative_phone || '-' }}</dd></div>
            <div><dt>Media sosial</dt><dd>{{ selectedApplication.social_link || '-' }}</dd></div>
          </dl>

          <form v-if="selectedApplication.status === 'PENDING'" class="decision-form" @submit.prevent>
            <label for="application-reason">Alasan keputusan</label>
            <textarea
              id="application-reason"
              v-model.trim="reason"
              minlength="3"
              maxlength="2000"
              rows="3"
              required
            />
            <div class="decision-actions">
              <AppButton
                type="button"
                :disabled="deciding || reason.length < 3"
                :loading="deciding"
                @click="decide('approve')"
              >
                Setujui
              </AppButton>
              <AppButton
                type="button"
                variant="danger"
                :disabled="deciding || reason.length < 3"
                :loading="deciding"
                @click="decide('reject')"
              >
                Tolak
              </AppButton>
            </div>
          </form>
        </template>
      </aside>
    </div>
  </section>
</template>

<style scoped>
.management-page { display: grid; gap: 1.25rem; }
.management-head { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; }
.management-head h1 { margin:.15rem 0 0; font-size:clamp(1.7rem,3vw,2.25rem); }
.management-head p:last-child { margin:.4rem 0 0; color:var(--muted); }
.management-toolbar { display:grid; gap:.75rem; }
.search-field { display:block; width:100%; }
.search-field input { width:100%; min-height:44px; padding:.65rem .8rem; border:1px solid var(--border); border-radius:10px; background:var(--surface); }
.filter-tabs { display:grid; grid-template-columns:repeat(6, minmax(0, 1fr)); gap:.35rem; width:100%; }
.filter-tabs--cio { grid-template-columns:repeat(4, minmax(0, 1fr)); }
.filter-tabs button { min-width:0; min-height:44px; white-space:normal; overflow-wrap:anywhere; padding:.4rem .55rem; border:1px solid var(--border); border-radius:999px; background:var(--surface); color:var(--text-soft); font:inherit; font-size:.82rem; line-height:1.25; cursor:pointer; }
.filter-tabs button.active { border-color:var(--brand-200); background:var(--brand-50); color:var(--brand-700); font-weight:700; }
.management-layout { display:grid; grid-template-columns:minmax(0,1fr) minmax(18rem,22rem); gap:1rem; align-items:start; }
.management-layout--single { grid-template-columns:minmax(0,1fr); }
.management-layout--single .record-panel { width:100%; }
.record-panel,.application-panel { border:1px solid var(--border); border-radius:14px; background:var(--surface); overflow:hidden; }
.application-panel { position:sticky; top:5.5rem; padding:1rem; }
.record-loading { display:grid; gap:.5rem; padding:.75rem; }
.record-list { margin:0; padding:0; list-style:none; }
.record-row { display:grid; grid-template-columns:minmax(0,1fr) auto auto; align-items:center; gap:1rem; min-height:92px; padding:.85rem 1rem; border-bottom:1px solid var(--border); }
.record-row:last-child { border-bottom:0; }
.record-main { display:grid; gap:.2rem; min-width:0; border:0; background:transparent; text-align:left; color:inherit; font:inherit; cursor:pointer; }
.record-main strong { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.record-kind { color:var(--brand-700); font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.07em; }
.record-meta,.record-date { color:var(--muted); font-size:.78rem; }
.record-side { display:grid; justify-items:end; gap:.25rem; }
.record-action { min-height:44px; display:inline-flex; align-items:center; border:0; background:transparent; color:var(--brand-700); font:inherit; font-size:.82rem; font-weight:700; cursor:pointer; }
.application-head { display:flex; justify-content:space-between; align-items:start; gap:.75rem; }
.application-head h2 { margin:.15rem 0 0; font-size:1.15rem; }
.application-details { display:grid; gap:.55rem; margin:1rem 0; }
.application-details div { display:grid; grid-template-columns:7rem minmax(0,1fr); gap:.5rem; }
.application-details dt { color:var(--muted); font-size:.78rem; }
.application-details dd { margin:0; overflow-wrap:anywhere; font-size:.82rem; font-weight:600; }
.decision-form { display:grid; gap:.55rem; padding-top:.8rem; border-top:1px solid var(--border); }
.decision-form label { font-size:.82rem; font-weight:700; }
.decision-form textarea { width:100%; resize:vertical; border:1px solid var(--border); border-radius:8px; padding:.6rem; font:inherit; }
.decision-actions { display:flex; gap:.5rem; }
@media (max-width:900px) { .management-layout { grid-template-columns:1fr; } .application-panel { position:static; } }
@media (max-width:900px) {
  .filter-tabs { grid-template-columns:repeat(3, minmax(0, 1fr)); }
  .filter-tabs--cio { grid-template-columns:repeat(2, minmax(0, 1fr)); }
}
@media (max-width:620px) {
  .management-head { align-items:start; }
  .record-row { grid-template-columns:minmax(0,1fr) auto; }
  .record-side { align-items:end; }
  .record-action { grid-column:1/-1; }
  .filter-tabs { grid-template-columns:repeat(2, minmax(0, 1fr)); }
}
</style>
