<template>
  <div class="flex h-screen bg-background overflow-hidden">
    <!-- サイドバー -->
    <aside class="w-60 bg-surface border-r border-border flex flex-col shadow-subtle z-10">
      <!-- ロゴ -->
      <div class="px-5 py-5 border-b border-border">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 bg-primary rounded-btn flex items-center justify-center">
            <span class="text-white font-bold text-sm">JP</span>
          </div>
          <div>
            <div class="font-bold text-sm text-text-primary leading-tight">J PREP CRM</div>
            <div class="text-xs text-text-secondary">× AI Platform</div>
          </div>
        </div>
      </div>

      <!-- ナビゲーション -->
      <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        <router-link v-for="item in navItems" :key="item.path" :to="item.path"
          class="sidebar-link" :class="{ active: isActive(item.path) }">
          <span class="text-lg">{{ item.icon }}</span>
          <span>{{ item.label }}</span>
        </router-link>
      </nav>

      <!-- ユーザー情報 -->
      <div class="px-3 py-4 border-t border-border">
        <div class="flex items-center gap-3 px-3 py-2">
          <div class="w-8 h-8 bg-primary-light rounded-full flex items-center justify-center">
            <span class="text-primary font-semibold text-sm">{{ userInitial }}</span>
          </div>
          <div class="flex-1 min-w-0">
            <div class="text-sm font-medium text-text-primary truncate">{{ authStore.user?.name }}</div>
            <div class="text-xs text-text-secondary truncate">{{ roleLabel }}</div>
          </div>
        </div>
        <button @click="handleLogout"
          class="mt-2 w-full text-left px-3 py-2 text-sm text-text-secondary hover:text-danger hover:bg-danger-light rounded-btn transition-colors duration-150">
          🚪 ログアウト
        </button>
      </div>
    </aside>

    <!-- メインコンテンツ -->
    <main class="flex-1 overflow-y-auto">
      <router-view />
    </main>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const navItems = [
  { path: '/dashboard', icon: '📊', label: '経営ダッシュボード' },
  { path: '/households', icon: '🏠', label: '世帯管理' },
  { path: '/leads', icon: '📋', label: 'リード管理' },
  { path: '/trials', icon: '🎓', label: '体験・入塾管理' },
  { path: '/attendance', icon: '📅', label: '出席・振替管理' },
  { path: '/churn', icon: '⚠️', label: '退塾予兆・NBA' },
  { path: '/knowledge', icon: '🔍', label: 'RAGナレッジ検索' },
  { path: '/line-chat', icon: '💬', label: 'LINEチャット' },
  { path: '/settings', icon: '⚙️', label: 'システム設定' },
]

const roleLabels: Record<string, string> = {
  admin: '管理者',
  manager: '校舎長',
  staff: 'スタッフ',
  teacher: '講師',
}

const userInitial = computed(() => authStore.user?.name?.charAt(0) ?? 'U')
const roleLabel = computed(() => roleLabels[authStore.user?.role ?? ''] ?? '')

function isActive(path: string): boolean {
  return route.path.startsWith(path)
}

async function handleLogout() {
  authStore.logout()
  router.push('/login')
}
</script>