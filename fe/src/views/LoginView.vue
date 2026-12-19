<template>
  <div class="login-page">
    <div class="login-card">
      <div class="login-logo">
        <div class="login-logo__icon">J</div>
        <div class="login-logo__text">
          <div class="login-logo__brand">J PREP</div>
          <div class="login-logo__sub">CRM × AI Platform</div>
        </div>
      </div>

      <h2 class="login-title">ログイン</h2>
      <p class="login-desc">メールアドレスとパスワードを入力してください</p>

      <form @submit.prevent="handleLogin" class="login-form">
        <div class="form-group">
          <label class="form-label">メールアドレス</label>
          <input
            v-model="email"
            type="email"
            class="form-input"
            placeholder="example@jprep.jp"
            required
            autocomplete="email"
          />
        </div>

        <div class="form-group">
          <label class="form-label">パスワード</label>
          <input
            v-model="password"
            type="password"
            class="form-input"
            placeholder="パスワードを入力"
            required
            autocomplete="current-password"
          />
        </div>

        <div class="login-options">
          <label class="checkbox-label">
            <input v-model="rememberMe" type="checkbox" />
            <span>ログイン状態を保持する</span>
          </label>
          <a href="#" class="forgot-link">パスワードを忘れた方はこちら</a>
        </div>

        <div v-if="errorMessage" class="error-alert">
          {{ errorMessage }}
        </div>

        <button type="submit" class="btn btn--primary btn--lg login-btn" :disabled="loading">
          <span v-if="loading" class="spinner" style="width:18px;height:18px;border-width:2px;"></span>
          <span>{{ loading ? 'ログイン中...' : 'ログイン' }}</span>
        </button>
      </form>

      <div class="demo-hint">
        <p>デモアカウント</p>
        <p>管理者: admin@jprep.jp / password</p>
        <p>スタッフ: staff@jprep.jp / password</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const email = ref('admin@jprep.jp')
const password = ref('password')
const rememberMe = ref(false)
const loading = ref(false)
const errorMessage = ref('')

async function handleLogin() {
  loading.value = true
  errorMessage.value = ''
  try {
    await authStore.login(email.value, password.value)
    router.push('/dashboard')
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'ログインに失敗しました'
  } finally {
    loading.value = false
  }
}
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;

.login-page {
  min-height: 100vh;
  background: $color-background;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.login-card {
  background: $color-surface;
  border-radius: $border-radius-card;
  box-shadow: 0 8px 32px rgba(0,0,0,0.1);
  padding: 48px 40px;
  width: 100%;
  max-width: 440px;
}

.login-logo {
  display: flex;
  align-items: center;
  gap: 14px;
  justify-content: center;
  margin-bottom: 32px;

  &__icon {
    width: 48px;
    height: 48px;
    background: $color-primary;
    color: white;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    font-weight: 800;
  }

  &__brand {
    font-size: 22px;
    font-weight: 800;
    color: $color-primary;
    line-height: 1.1;
  }

  &__sub {
    font-size: 12px;
    color: $color-text-secondary;
  }
}

.login-title {
  font-size: $font-size-2xl;
  font-weight: 700;
  color: $color-text-primary;
  text-align: center;
  margin-bottom: 8px;
}

.login-desc {
  font-size: $font-size-sm;
  color: $color-text-secondary;
  text-align: center;
  margin-bottom: 28px;
}

.login-form {
  display: flex;
  flex-direction: column;
}

.login-options {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 20px;
  font-size: $font-size-sm;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
  color: $color-text-primary;

  input[type="checkbox"] {
    accent-color: $color-primary;
    width: 16px;
    height: 16px;
  }
}

.forgot-link {
  color: $color-primary;
  font-size: 13px;
}

.error-alert {
  background: rgba($color-danger, 0.1);
  border: 1px solid rgba($color-danger, 0.3);
  border-radius: $border-radius-btn;
  color: $color-danger;
  padding: 10px 14px;
  font-size: $font-size-sm;
  margin-bottom: 16px;
}

.login-btn {
  width: 100%;
  justify-content: center;
  font-size: $font-size-base;
  padding: 13px;
}

.demo-hint {
  margin-top: 24px;
  padding: 14px;
  background: $color-background;
  border-radius: $border-radius-btn;
  font-size: 12px;
  color: $color-text-secondary;
  line-height: 1.8;
  border: 1px solid $color-border;
  text-align: center;

  p:first-child {
    font-weight: 600;
    color: $color-text-primary;
    margin-bottom: 2px;
  }
}
</style>