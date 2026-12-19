<template>
  <div class="app-layout">
    <!-- サイドバー -->
    <aside class="sidebar">
      <div class="sidebar__logo">
        <div class="logo-icon">J</div>
        <div class="logo-text">
          <span class="logo-brand">J PREP</span>
          <span class="logo-sub">CRM × AI</span>
        </div>
      </div>

      <nav class="sidebar__nav">
        <router-link
          v-for="item in navItems"
          :key="item.path"
          :to="item.path"
          class="nav-item"
          :class="{ active: isActive(item.path) }"
        >
          <span class="nav-icon" v-html="item.icon"></span>
          <span class="nav-label">{{ item.label }}</span>
          <span v-if="item.badge" class="nav-badge">{{ item.badge }}</span>
        </router-link>
      </nav>

      <div class="sidebar__footer">
        <div class="user-info">
          <div class="user-avatar">{{ userInitial }}</div>
          <div class="user-details">
            <div class="user-name">{{ authStore.user?.name }}</div>
            <div class="user-role">{{ roleLabel }}</div>
          </div>
        </div>
        <button class="logout-btn" @click="handleLogout">ログアウト</button>
      </div>
    </aside>

    <!-- メインコンテンツ -->
    <main class="main-content">
      <header class="page-header">
        <div class="page-header__left">
          <h1 class="page-title">{{ currentPageTitle }}</h1>
        </div>
        <div class="page-header__right">
          <span class="current-date">{{ currentDate }}</span>
        </div>
      </header>
      <div class="page-content">
        <slot />
      </div>
    </main>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import dayjs from 'dayjs'
import 'dayjs/locale/ja'
dayjs.locale('ja')

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const navItems = [
  { path: '/dashboard', label: '経営ダッシュボード', icon: '📊' },
  { path: '/households', label: '世帯管理', icon: '🏠' },
  { path: '/leads', label: 'リード管理', icon: '📋' },
  { path: '/trials', label: '体験・入塾管理', icon: '📅' },
  { path: '/attendance', label: '出席・振替管理', icon: '✅' },
  { path: '/churn', label: '退塾予兆・NBA', icon: '⚠️' },
  { path: '/knowledge', label: 'ナレッジ検索', icon: '🔍' },
  { path: '/line-chat', label: 'LINEチャット', icon: '💬' },
  { path: '/settings', label: 'システム設定', icon: '⚙️' },
]

const pageTitles: Record<string, string> = {
  '/dashboard': '経営ダッシュボード',
  '/households': '世帯一覧',
  '/leads': 'カンバン式リード管理',
  '/trials': '体験・入塾手続管理',
  '/attendance': '出席・振替管理',
  '/churn': '退塾予兆検知・次善アクション',
  '/knowledge': 'RAGナレッジ検索',
  '/line-chat': 'LINEチャット連携',
  '/settings': 'システム設定',
}

const currentPageTitle = computed(() => {
  if (route.path.startsWith('/households/')) return 'Household 360ビュー'
  return pageTitles[route.path] || ''
})

const currentDate = computed(() => dayjs().format('YYYY年M月D日（ddd）'))

const userInitial = computed(() => authStore.user?.name?.charAt(0) || 'U')

const roleLabel = computed(() => {
  const map: Record<string, string> = {
    admin: '経営層',
    manager: '校舎管理者',
    staff: '校舎スタッフ',
    parent: '保護者',
  }
  return map[authStore.user?.role || ''] || ''
})

function isActive(path: string) {
  if (path === '/households') return route.path === '/households' || route.path.startsWith('/households/')
  return route.path === path
}

async function handleLogout() {
  await authStore.logout()
  router.push('/login')
}
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;

.app-layout {
  display: flex;
  min-height: 100vh;
  background: $color-background;
}

.sidebar {
  width: $sidebar-width;
  background: $color-surface;
  border-right: 1px solid $color-border;
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0;
  left: 0;
  height: 100vh;
  z-index: 100;
  box-shadow: $shadow-card;

  &__logo {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 20px 20px 16px;
    border-bottom: 1px solid $color-border;
  }

  &__nav {
    flex: 1;
    padding: 12px 0;
    overflow-y: auto;
  }

  &__footer {
    padding: 16px;
    border-top: 1px solid $color-border;
  }
}

.logo-icon {
  width: 36px;
  height: 36px;
  background: $color-primary;
  color: white;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  font-weight: 700;
  flex-shrink: 0;
}

.logo-text {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.logo-brand {
  font-size: 15px;
  font-weight: 700;
  color: $color-primary;
}

.logo-sub {
  font-size: 11px;
  color: $color-text-secondary;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 20px;
  color: $color-text-secondary;
  font-size: $font-size-sm;
  font-weight: 500;
  transition: all 0.15s;
  border-left: 3px solid transparent;
  text-decoration: none;

  &:hover {
    background: rgba($color-primary, 0.05);
    color: $color-primary;
  }

  &.active {
    background: rgba($color-primary, 0.08);
    color: $color-primary;
    border-left-color: $color-primary;
  }
}

.nav-icon {
  font-size: 16px;
  width: 20px;
  text-align: center;
  flex-shrink: 0;
}

.nav-label {
  flex: 1;
  font-size: 13px;
}

.nav-badge {
  background: $color-danger;
  color: white;
  border-radius: 10px;
  padding: 1px 6px;
  font-size: 11px;
  font-weight: 600;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
}

.user-avatar {
  width: 32px;
  height: 32px;
  background: $color-primary;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  font-weight: 600;
  flex-shrink: 0;
}

.user-name {
  font-size: 13px;
  font-weight: 600;
  color: $color-text-primary;
}

.user-role {
  font-size: 11px;
  color: $color-text-secondary;
}

.logout-btn {
  width: 100%;
  padding: 7px;
  border: 1px solid $color-border;
  border-radius: $border-radius-btn;
  background: none;
  font-size: 12px;
  color: $color-text-secondary;
  cursor: pointer;
  font-family: $font-family-base;
  transition: all 0.2s;

  &:hover {
    background: $color-background;
    color: $color-danger;
    border-color: $color-danger;
  }
}

.main-content {
  margin-left: $sidebar-width;
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 28px;
  background: $color-surface;
  border-bottom: 1px solid $color-border;
  height: $header-height;
  position: sticky;
  top: 0;
  z-index: 50;
  box-shadow: $shadow-card;
}

.page-title {
  font-size: $font-size-xl;
  font-weight: 700;
  color: $color-text-primary;
}

.current-date {
  font-size: $font-size-sm;
  color: $color-text-secondary;
}

.page-content {
  padding: 24px 28px;
  flex: 1;
}
</style>