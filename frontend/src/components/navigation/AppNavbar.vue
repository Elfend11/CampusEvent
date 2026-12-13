<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

import AppButton from '@/components/ui/AppButton.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const mobileOpen = ref(false)
const accountOpen = ref(false)
const scrolled = ref(false)
const accountRef = ref(null)

const isAdmin = computed(() => auth.hasRole('SUPER_ADMIN'))
const isCio = computed(() => auth.isCio)
const isStaff = computed(() => auth.isStaff)
const isStudent = computed(() => auth.hasRole('STUDENT'))

// Candidates who are not Staff yet still need a discoverable way into their
// invitation inbox. Keep it in the account menu so it does not become a
// permanent primary-menu item for every student dashboard. A CIO who is also
// Staff keeps the CIO menu (CIO context wins), so the account link still needs
// to cover that combination.
const showInvitationInbox = computed(
  () => auth.isAuthenticated && !isAdmin.value && (!isStaff.value || isCio.value),
)

const menuItems = computed(() => {
  if (!auth.isAuthenticated) {
    return [
      { label: 'Beranda', to: { name: 'home' } },
      { label: 'Jelajahi Event', to: { name: 'events' } },
    ]
  }

  if (isAdmin.value) {
    return [
      { label: 'Dashboard', to: { name: 'dashboard' } },
      { label: 'Manajemen Organisasi', to: { name: 'organizations' } },
      { label: 'Review Transfer CIO', to: { name: 'admin-cio-transfers' } },
      { label: 'Profil Admin', to: { name: 'profile' } },
      { label: 'Lihat Situs', to: { name: 'home' } },
    ]
  }

  if (isCio.value) {
    const cioOrganization = auth.user?.cio_organizations?.[0]
    return [
      { label: 'Dashboard', to: { name: 'dashboard' } },
      { label: 'Organisasi', to: { name: 'organizations' } },
      {
        label: 'Transfer CIO',
        to: cioOrganization
          ? { name: 'organization-detail', params: { id: cioOrganization.id }, query: { tab: 'transfer' } }
          : { name: 'organizations' },
      },
      { label: 'Lihat Situs', to: { name: 'home' } },
    ]
  }

  if (isStaff.value) {
    return [
      { label: 'Beranda', to: { name: 'home' } },
      { label: 'Organisasi', to: { name: 'staff-organizations' } },
      { label: 'Undangan Staff', to: { name: 'staff-invitations' } },
      { label: 'Lihat Situs', to: { name: 'home' } },
    ]
  }

  const items = [
    { label: 'Beranda', to: { name: 'home' } },
    { label: 'Jelajahi Event', to: { name: 'events' } },
    { label: 'Dashboard', to: { name: 'dashboard' } },
  ]

  if (isStudent.value) {
    items.push({ label: 'Tiket', to: { name: 'tickets' } })
  }

  return items
})

const initials = computed(() => {
  const name = auth.user?.name?.trim()
  if (!name) return 'CE'

  return name
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
    .toUpperCase()
})

function isActive(item) {
  if (item.to.name === 'home') return route.name === 'home'
  if (item.to.name === 'events') return ['events', 'event-detail'].includes(route.name)
  if (item.to.name === 'tickets') return ['tickets', 'ticket-detail'].includes(route.name)
  if (item.to.name === 'organizations') {
    return ['organizations', 'organization-detail'].includes(route.name)
      && route.query.tab !== 'transfer'
  }
  if (item.to.name === 'organization-detail') {
    return route.name === 'organization-detail' && route.query.tab === 'transfer'
  }
  if (item.to.name === 'staff-organizations') {
    return route.name === 'staff-organizations'
  }
  if (item.to.name === 'staff-invitations') {
    return route.name === 'staff-invitations'
  }
  if (item.to.name === 'manage-events') return ['manage-events', 'event-create', 'event-edit'].includes(route.name)
  return route.name === item.to.name
}

function closeMenus() {
  mobileOpen.value = false
  accountOpen.value = false
  document.body.style.overflow = ''
}

function toggleMobileMenu() {
  mobileOpen.value = !mobileOpen.value

  if (mobileOpen.value) {
    accountOpen.value = false
  }
}

async function logout() {
  closeMenus()

  try {
    await auth.logout()
  } catch {
    // The store clears the local session even when the request fails.
  } finally {
    await router.push({ name: 'home' })
  }
}

function onDocumentClick(event) {
  if (accountOpen.value && accountRef.value && !accountRef.value.contains(event.target)) {
    accountOpen.value = false
  }
}

function onKeydown(event) {
  if (event.key === 'Escape') closeMenus()
}

function onScroll() {
  scrolled.value = window.scrollY > 8
}

watch(() => route.fullPath, () => closeMenus())

watch(mobileOpen, (open) => {
  document.body.style.overflow = open ? 'hidden' : ''
})

onMounted(() => {
  document.addEventListener('pointerdown', onDocumentClick)
  document.addEventListener('keydown', onKeydown)
  window.addEventListener('scroll', onScroll, { passive: true })
  onScroll()
})

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onDocumentClick)
  document.removeEventListener('keydown', onKeydown)
  window.removeEventListener('scroll', onScroll)
  document.body.style.overflow = ''
})
</script>

<template>
  <header class="global-header" :class="{ 'is-scrolled': scrolled }">
    <a class="skip-link" href="#main">Lewati ke konten</a>

    <div class="global-header__inner">
      <div class="brand-area">
        <RouterLink to="/" class="brand" aria-label="CampusEvent beranda" @click="closeMenus">
          <span class="brand__mark" aria-hidden="true">
            <svg viewBox="0 0 32 32" width="30" height="30">
              <rect width="32" height="32" rx="9" fill="currentColor" />
              <path d="M8.5 11.5A2.5 2.5 0 0 1 11 9h10a2.5 2.5 0 0 1 2.5 2.5v1.7a2.8 2.8 0 0 0 0 5.6v1.7A2.5 2.5 0 0 1 21 23H11a2.5 2.5 0 0 1-2.5-2.5v-1.7a2.8 2.8 0 0 0 0-5.6z" fill="#fff" />
            </svg>
          </span>
          <span class="brand__text">Campus<span>Event</span></span>
        </RouterLink>
        <span v-if="isAdmin" class="context-tag">Pengelola</span>
        <span v-else-if="isCio" class="context-tag">CIO</span>
        <span v-else-if="isStaff" class="context-tag">Staff</span>
      </div>

      <nav class="desktop-nav" aria-label="Navigasi utama">
        <RouterLink
          v-for="item in menuItems"
          :key="`${item.label}-${item.to.name}`"
          :to="item.to"
          class="nav-link"
          :class="{ 'nav-link--active': isActive(item) }"
          :aria-current="isActive(item) ? 'page' : undefined"
        >
          {{ item.label }}
        </RouterLink>
      </nav>

      <div class="header-actions">
        <template v-if="auth.isAuthenticated">
          <div ref="accountRef" class="account">
            <button
              type="button"
              class="account-trigger"
              :aria-expanded="accountOpen"
              aria-controls="global-account-menu"
              @click="accountOpen = !accountOpen"
            >
              <span class="avatar">{{ initials }}</span>
              <span class="account-name">{{ auth.user?.name }}</span>
            </button>
            <Transition name="pop">
              <div v-if="accountOpen" id="global-account-menu" class="account-menu">
                <div class="account-head">
                  <strong>{{ auth.user?.name }}</strong>
                  <span>{{ auth.user?.email }}</span>
                </div>
                <RouterLink
                  v-if="showInvitationInbox"
                  :to="{ name: 'staff-invitations' }"
                  class="account-link"
                  @click="closeMenus"
                >
                  Undangan Staff
                </RouterLink>
                <button type="button" class="logout-button" @click="logout">Keluar</button>
              </div>
            </Transition>
          </div>
        </template>
        <template v-else>
          <RouterLink :to="{ name: 'login' }" class="login-link">Masuk</RouterLink>
          <AppButton :to="{ name: 'register' }" size="sm">Daftar</AppButton>
        </template>

        <button
          type="button"
          class="menu-toggle"
          :aria-expanded="mobileOpen"
          aria-controls="global-mobile-menu"
          :aria-label="mobileOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
          @click="toggleMobileMenu"
        >
          <span></span><span></span>
        </button>
      </div>
    </div>

    <Teleport to="body">
      <div v-if="mobileOpen" class="drawer-overlay" @click="closeMenus"></div>
      <Transition name="drawer">
        <aside v-if="mobileOpen" id="global-mobile-menu" class="mobile-drawer" aria-label="Menu navigasi">
          <div class="drawer-head">
            <RouterLink to="/" class="brand" @click="closeMenus">
              <span class="brand__text">Campus<span>Event</span></span>
            </RouterLink>
            <button type="button" class="drawer-close" aria-label="Tutup menu" @click="closeMenus">×</button>
          </div>
          <nav class="drawer-nav" aria-label="Navigasi mobile">
            <RouterLink
              v-for="item in menuItems"
              :key="`mobile-${item.label}-${item.to.name}`"
              :to="item.to"
              class="drawer-link"
              :class="{ 'drawer-link--active': isActive(item) }"
              :aria-current="isActive(item) ? 'page' : undefined"
              @click="closeMenus"
            >
              {{ item.label }}
            </RouterLink>
          </nav>
          <div v-if="auth.isAuthenticated" class="drawer-account">
            <strong>{{ auth.user?.name }}</strong>
            <span>{{ auth.user?.email }}</span>
            <RouterLink
              v-if="showInvitationInbox"
              :to="{ name: 'staff-invitations' }"
              class="drawer-link"
              @click="closeMenus"
            >
              Undangan Staff
            </RouterLink>
            <AppButton variant="secondary" block @click="logout">Keluar</AppButton>
          </div>
          <div v-else class="drawer-account">
            <AppButton :to="{ name: 'login' }" variant="secondary" block @click="closeMenus">Masuk</AppButton>
            <AppButton :to="{ name: 'register' }" block @click="closeMenus">Daftar</AppButton>
          </div>
        </aside>
      </Transition>
    </Teleport>
  </header>
</template>

<style scoped>
.global-header {
  position: sticky;
  top: 0;
  z-index: 80;
  border-top: 3px solid var(--brand);
  border-bottom: 1px solid transparent;
  background: rgb(255 255 255 / 94%);
  backdrop-filter: blur(14px);
  transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
}

.global-header.is-scrolled {
  border-bottom-color: var(--border);
  box-shadow: 0 8px 24px -20px rgb(15 23 42 / 35%);
}

.global-header__inner {
  display: grid;
  width: 100%;
  max-width: var(--container);
  min-height: 66px;
  grid-template-columns: auto minmax(0, 1fr) auto;
  align-items: center;
  gap: 1rem;
  margin: 0 auto;
  padding: 0 clamp(1rem, 4vw, 2rem);
}

.brand-area,
.brand,
.header-actions,
.desktop-nav,
.account,
.account-trigger {
  display: flex;
  align-items: center;
}

.brand-area { gap: 0.6rem; }
.brand { gap: 0.5rem; }
.brand__mark { display: inline-flex; color: var(--brand); }
.brand__text { color: var(--text); font-size: 1.08rem; font-weight: 800; letter-spacing: var(--tracking-tight); }
.brand__text span { color: var(--brand); }

.context-tag {
  padding: 0.18rem 0.5rem;
  border: 1px solid var(--brand-200);
  border-radius: var(--radius-full);
  background: var(--brand-50);
  color: var(--brand-700);
  font-size: 0.62rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.desktop-nav {
  justify-content: center;
  gap: 0.15rem;
  min-width: 0;
}

.nav-link {
  min-height: 44px;
  display: inline-flex;
  align-items: center;
  padding: 0 0.75rem;
  border-radius: var(--radius-full);
  color: var(--text-soft);
  font-size: 0.82rem;
  font-weight: 650;
  white-space: nowrap;
}

.nav-link:hover,
.nav-link--active {
  background: var(--brand-50);
  color: var(--brand-700);
}

.header-actions { justify-content: flex-end; gap: 0.5rem; }
.login-link { min-height: 44px; display: inline-flex; align-items: center; padding: 0 0.7rem; font-size: 0.82rem; font-weight: 700; }

.account { position: relative; }
.account-trigger {
  min-height: 44px;
  gap: 0.45rem;
  padding: 0.25rem 0.55rem 0.25rem 0.25rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-full);
  background: var(--surface);
  color: var(--text);
  cursor: pointer;
}
.avatar {
  display: grid;
  width: 2rem;
  height: 2rem;
  place-items: center;
  border-radius: 50%;
  background: var(--brand);
  color: #fff;
  font-size: 0.72rem;
  font-weight: 800;
}
.account-name { max-width: 9rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 0.82rem; font-weight: 700; }
.account-menu {
  position: absolute;
  top: calc(100% + 0.5rem);
  right: 0;
  width: 16rem;
  padding: 0.45rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  background: var(--surface);
  box-shadow: var(--shadow-lg);
}
.account-head { display: grid; gap: 0.15rem; padding: 0.65rem 0.7rem 0.8rem; border-bottom: 1px solid var(--border); }
.account-head strong,
.account-head span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.account-head span { color: var(--muted); font-size: 0.78rem; }
.account-link { display: flex; min-height: 44px; align-items: center; padding: 0.5rem 0.7rem; border-radius: var(--radius-sm); color: var(--brand-700); font-size: 0.86rem; font-weight: 700; }
.account-link:hover { background: var(--brand-50); }
.logout-button { width: 100%; min-height: 44px; margin-top: 0.35rem; border: 0; background: transparent; color: var(--error); text-align: left; padding: 0.5rem 0.7rem; cursor: pointer; font: inherit; font-weight: 700; }

.menu-toggle {
  display: none;
  width: 44px;
  height: 44px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 5px;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  background: var(--surface);
}
.menu-toggle span { width: 18px; height: 2px; border-radius: 2px; background: var(--text); }

.drawer-overlay { position: fixed; inset: 0; z-index: 110; background: rgb(15 23 42 / 42%); backdrop-filter: blur(2px); }
.mobile-drawer {
  position: fixed;
  top: 0;
  right: 0;
  z-index: 120;
  width: min(88vw, 360px);
  height: 100dvh;
  display: flex;
  flex-direction: column;
  padding: 1rem 1.1rem 1.5rem;
  border-left: 1px solid var(--border);
  background: var(--surface);
  box-shadow: var(--shadow-lg);
}
.drawer-head { display: flex; align-items: center; justify-content: space-between; min-height: 48px; border-bottom: 1px solid var(--border); }
.drawer-close { width: 44px; height: 44px; border: 1px solid var(--border); border-radius: var(--radius-md); background: var(--surface); font-size: 1.5rem; }
.drawer-nav { display: grid; gap: 0.15rem; padding: 0.75rem 0; }
.drawer-link { min-height: 46px; display: flex; align-items: center; padding: 0.55rem 0.7rem; border-radius: var(--radius-md); color: var(--text-soft); font-size: 0.9rem; font-weight: 650; }
.drawer-link--active { background: var(--brand-50); color: var(--brand-700); }
.drawer-account { display: grid; gap: 0.45rem; margin-top: auto; padding-top: 1rem; border-top: 1px solid var(--border); }
.drawer-account strong { font-size: 0.9rem; }
.drawer-account span { color: var(--muted); font-size: 0.78rem; }

.pop-enter-active,
.pop-leave-active { transition: 0.15s ease; }
.pop-enter-from,
.pop-leave-to { opacity: 0; transform: translateY(-4px); }
.drawer-enter-active,
.drawer-leave-active { transition: 0.2s ease; }
.drawer-enter-from,
.drawer-leave-to { transform: translateX(100%); }

.skip-link { position: absolute; left: -9999px; }
.skip-link:focus { left: 1rem; top: 0.5rem; z-index: 200; background: var(--surface); padding: 0.5rem 0.75rem; border-radius: var(--radius-md); }

@media (max-width: 980px) {
  .desktop-nav { display: none; }
  .global-header__inner { grid-template-columns: auto minmax(0, 1fr) auto; }
  .menu-toggle { display: flex; }
  .account-name { display: none; }
}

@media (max-width: 520px) {
  .context-tag { display: none; }
  .account-trigger { padding: 0.25rem; }
  .login-link { display: none; }
}
</style>
