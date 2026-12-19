<template>
  <div class="min-h-screen bg-background flex items-center justify-center p-4">
    <div class="w-full max-w-md">
      <!-- ロゴ -->
      <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-primary rounded-card mb-4 shadow-subtle-md">
          <span class="text-white font-bold text-2xl">JP</span>
        </div>
        <h1 class="text-2xl font-bold text-text-primary">J PREP CRM × AI Platform</h1>
        <p class="text-text-secondary text-sm mt-2">スタッフ・管理者ログイン</p>
      </div>

      <!-- ログインカード -->
      <div class="card">
        <form @submit.prevent="handleLogin" class="space-y-5">
          <div>
            <label class="form-label">メールアドレス</label>
            <input
              v-model="email"
              type="email"
              class="form-input"
              placeholder="example@jprep.jp"
              autocomplete="email"
              required
            />
          </div>

          <div>
            <label class="form-label">パスワード</label>
            <input
              v-model="password"
              type="password"
              class="form-input"
              placeholder="パスワードを入力"
              autocomplete="current-password"
              required
            />
          </div>

          <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 cursor-pointer">
              <input v-model="rememberMe" type="checkbox" class="w-4 h-4 accent-primary" />
              <span class="text-sm text-text-secondary">ログイン状態を保持する</span>
            </label>
            <button type="button" class="text-sm text-primary hover:text-primary-dark transition-colors">
              パスワードを忘れた方はこちら
            </button>
          </div>

          <div v-if="errorMessage" class="bg-danger-light border border-danger/20 rounded-btn px-4 py-3 text-danger text-sm">
            {{ errorMessage }}
          </div>

          <button type="submit" :disabled="loading" class="btn-primary w-full text-center justify-center flex items-center gap-2 py-3">
            <span v-if="loading">ログイン中...</span>
            <span v-else>ログイン</span>
          </button>
        </form>

        <!-- デモ情報 -->
        <div class="mt-6 p-4 bg-background rounded-btn">
          <p class="text-xs text-text-secondary font-semibold mb-2">デモアカウント</p>
          <div class="space-y-1 text-xs text-text-secondary">
            <div class="flex justify-between">
              <span>管理者：</span>
              <span class="font-mono">admin@jprep.jp / password</span>
            </div>
            <div class="flex justify-between">
              <span>校舎長：</span>
              <span class="font-mono">manager@jprep.jp / password</span>
            </div>
            <div class="flex justify-between">
              <span>スタッフ：</span>
              <span class="font-mono">staff@jprep.jp / password</span>
            </div>
          </div>
        </div>
      </div>

      <p class="text-center text-xs text-text-secondary mt-6">
        © 2026 J PREP × VNEXT. All rights reserved.
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const email = ref('')
const password = ref('')
const rememberMe = ref(false)
const loading = ref(false)
const errorMessage = ref('')

async function handleLogin() {
  errorMessage.value = ''
  loading.value = true
  try {
    await authStore.login(email.value, password.value)
    router.push('/dashboard')
  } catch (err: any) {
    errorMessage.value = err.response?.data?.error || 'ログインに失敗しました。メールアドレスとパスワードを確認してください。'
  } finally {
    loading.value = false
  }
}
</script>