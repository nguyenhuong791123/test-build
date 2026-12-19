<template>
  <AppLayout>
    <div class="settings-page">
      <div class="settings-layout">
        <!-- カテゴリナビ -->
        <aside class="settings-nav">
          <div class="card" style="padding:8px 0">
            <div
              v-for="cat in categories"
              :key="cat.id"
              class="settings-nav-item"
              :class="{ active: activeCategory === cat.id }"
              @click="activeCategory = cat.id"
            >
              <span>{{ cat.icon }}</span>
              <span>{{ cat.label }}</span>
            </div>
          </div>
        </aside>

        <!-- コンテンツ -->
        <main class="settings-content">
          <!-- ユーザー管理 -->
          <div v-if="activeCategory === 'users'" class="card">
            <div class="section-header">
              <h2 class="section-title">ユーザー管理</h2>
              <button class="btn btn--primary" @click="showInviteModal = true">＋ ユーザーを招待</button>
            </div>
            <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
            <table v-else class="data-table">
              <thead>
                <tr>
                  <th>氏名</th>
                  <th>メールアドレス</th>
                  <th>ロール</th>
                  <th>担当校舎</th>
                  <th>ステータス</th>
                  <th>登録日</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="user in users" :key="user.id">
                  <td>
                    <div class="user-cell">
                      <div class="user-avatar-sm">{{ user.name?.charAt(0) }}</div>
                      <span>{{ user.name }}</span>
                    </div>
                  </td>
                  <td>{{ user.email }}</td>
                  <td><span :class="`badge badge--${roleBadge(user.role)}`">{{ roleLabel(user.role) }}</span></td>
                  <td>{{ user.branch?.name || '全校舎' }}</td>
                  <td><span :class="`badge badge--${user.is_active ? 'success' : 'neutral'}`">{{ user.is_active ? '有効' : '無効' }}</span></td>
                  <td>{{ formatDate(user.created_at) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- 監査ログ -->
          <div v-if="activeCategory === 'audit'" class="card">
            <div class="section-header">
              <h2 class="section-title">PII閲覧・マスキング解除監査ログ</h2>
              <button class="btn btn--secondary" @click="exportAuditLog">📥 監査ログをエクスポート</button>
            </div>
            <div class="audit-info">
              <span class="badge badge--info">改ざん不可</span>
              <span style="font-size:13px;color:#666">PII閲覧・マスキング解除の全操作を5年間保管しています</span>
            </div>
            <table class="data-table">
              <thead>
                <tr>
                  <th>操作者</th>
                  <th>操作種別</th>
                  <th>対象</th>
                  <th>IPアドレス</th>
                  <th>日時</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="log in auditLogs" :key="log.id">
                  <td>{{ log.user }}</td>
                  <td>
                    <span :class="`badge badge--${log.action === 'マスキング解除' ? 'danger' : 'info'}`">
                      {{ log.action }}
                    </span>
                  </td>
                  <td>{{ log.target }}</td>
                  <td><code style="font-size:12px">{{ log.ip_address }}</code></td>
                  <td>{{ formatDate(log.created_at) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- データインポート -->
          <div v-if="activeCategory === 'import'" class="card">
            <h2 class="section-title">データインポート</h2>
            <div class="import-area">
              <div class="import-box" @dragover.prevent @drop.prevent="handleDrop">
                <div class="import-box__icon">📂</div>
                <div class="import-box__text">CSVファイルをドラッグ＆ドロップ<br>または</div>
                <button class="btn btn--secondary" @click="triggerFileInput">ファイルを選択</button>
                <input ref="fileInputEl" type="file" accept=".csv,.xlsx" style="display:none" @change="handleFileSelect" />
              </div>
              <div class="import-notes">
                <h3>インポート対応データ</h3>
                <ul>
                  <li>校舎別Excelデータ（.xlsx）</li>
                  <li>生徒情報CSV（匿名化サンプル対応）</li>
                  <li>出席記録CSV</li>
                </ul>
              </div>
            </div>
          </div>
        </main>
      </div>
    </div>

    <!-- ユーザー招待モーダル -->
    <div v-if="showInviteModal" class="modal-overlay" @click.self="showInviteModal = false">
      <div class="modal">
        <div class="modal__header">
          <h2>ユーザーを招待</h2>
          <button class="close-btn" @click="showInviteModal = false">✕</button>
        </div>
        <div class="modal__body">
          <div class="form-group">
            <label class="form-label">氏名 <span class="required">*</span></label>
            <input v-model="inviteForm.name" class="form-input" placeholder="田中 太郎" />
          </div>
          <div class="form-group">
            <label class="form-label">メールアドレス <span class="required">*</span></label>
            <input v-model="inviteForm.email" class="form-input" type="email" placeholder="tanaka@jprep.jp" />
          </div>
          <div class="form-group">
            <label class="form-label">ロール <span class="required">*</span></label>
            <select v-model="inviteForm.role" class="form-select">
              <option value="staff">校舎スタッフ</option>
              <option value="manager">校舎管理者</option>
              <option value="admin">経営層</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">担当校舎</label>
            <select v-model="inviteForm.branch_id" class="form-select">
              <option value="">全校舎（制限なし）</option>
              <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
          </div>
        </div>
        <div class="modal__footer">
          <button class="btn btn--secondary" @click="showInviteModal = false">キャンセル</button>
          <button class="btn btn--primary" @click="inviteUser" :disabled="inviteLoading">
            {{ inviteLoading ? '招待中...' : '招待する' }}
          </button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import AppLayout from '@/components/layout/AppLayout.vue'
import api from '@/api/client'
import { useToastStore } from '@/stores/toast'
import dayjs from 'dayjs'

const toastStore = useToastStore()
const activeCategory = ref('users')
const users = ref<any[]>([])
const branches = ref<any[]>([])
const auditLogs = ref<any[]>([])
const loading = ref(false)
const showInviteModal = ref(false)
const inviteLoading = ref(false)
const fileInputEl = ref<HTMLInputElement | null>(null)
const inviteForm = ref({ name: '', email: '', role: 'staff', branch_id: '' })

const categories = [
  { id: 'users', label: 'ユーザー管理', icon: '👥' },
  { id: 'audit', label: 'PII監査ログ', icon: '🔒' },
  { id: 'import', label: 'データインポート', icon: '📂' },
]

async function loadUsers() {
  loading.value = true
  try {
    const res = await api.get('/settings/users')
    users.value = res.data.data
  } finally { loading.value = false }
}

async function loadAuditLogs() {
  try {
    const res = await api.get('/settings/audit-log')
    auditLogs.value = res.data.data
  } catch {}
}

async function inviteUser() {
  if (!inviteForm.value.name || !inviteForm.value.email) {
    toastStore.show('氏名とメールアドレスは必須です', 'error'); return
  }
  inviteLoading.value = true
  try {
    await api.post('/settings/users/invite', inviteForm.value)
    toastStore.show('ユーザーを招待しました')
    showInviteModal.value = false
    inviteForm.value = { name: '', email: '', role: 'staff', branch_id: '' }
    loadUsers()
  } catch (e: any) {
    toastStore.show(e.response?.data?.message || '招待に失敗しました', 'error')
  } finally { inviteLoading.value = false }
}

function triggerFileInput() { fileInputEl.value?.click() }
function handleFileSelect(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (file) toastStore.show(`「${file.name}」を選択しました。インポートを開始します（デモ）`)
}
function handleDrop(e: DragEvent) {
  const file = e.dataTransfer?.files?.[0]
  if (file) toastStore.show(`「${file.name}」をドロップしました（デモ）`)
}

function exportAuditLog() {
  const rows = [['操作者', '操作種別', '対象', 'IPアドレス', '日時'], ...auditLogs.value.map(l => [l.user, l.action, l.target, l.ip_address, formatDate(l.created_at)])]
  const csv = rows.map(r => r.join(',')).join('\n')
  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv' })
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'audit_log.csv'; a.click()
}

function formatDate(d: string) { return dayjs(d).format('YYYY/MM/DD HH:mm') }
function roleLabel(r: string) { return { admin: '経営層', manager: '校舎管理者', staff: '校舎スタッフ', parent: '保護者' }[r] || r }
function roleBadge(r: string) { return { admin: 'danger', manager: 'warning', staff: 'info', parent: 'neutral' }[r] || 'neutral' }

onMounted(async () => {
  const res = await api.get('/settings/branches')
  branches.value = res.data
  loadUsers()
  loadAuditLogs()
})
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;

.settings-page { max-width: 1100px; }
.settings-layout { display: grid; grid-template-columns: 200px 1fr; gap: 20px; align-items: start; }

.settings-nav-item {
  display: flex; align-items: center; gap: 10px;
  padding: 12px 20px; cursor: pointer; font-size: 14px; font-weight: 500;
  color: $color-text-secondary; transition: all 0.15s;
  border-left: 3px solid transparent;

  &:hover { background: rgba($color-primary, 0.05); color: $color-primary; }
  &.active { background: rgba($color-primary, 0.08); color: $color-primary; border-left-color: $color-primary; font-weight: 600; }
}

.settings-content { display: flex; flex-direction: column; gap: 16px; }

.section-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
.section-title { font-size: $font-size-xl; font-weight: 700; }

.user-cell { display: flex; align-items: center; gap: 8px; }
.user-avatar-sm {
  width: 28px; height: 28px; background: $color-primary; color: white;
  border-radius: 50%; display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 600; flex-shrink: 0;
}

.audit-info { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }

.import-area { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 16px; }
.import-box {
  border: 2px dashed $color-border; border-radius: $border-radius-card;
  padding: 40px 20px; text-align: center; display: flex; flex-direction: column;
  align-items: center; gap: 12px; background: $color-background;
  transition: border-color 0.2s;
  &:hover { border-color: $color-primary; }

  &__icon { font-size: 40px; }
  &__text { font-size: 13px; color: $color-text-secondary; line-height: 1.6; }
}
.import-notes {
  h3 { font-size: 14px; font-weight: 600; margin-bottom: 12px; }
  ul { list-style: none; display: flex; flex-direction: column; gap: 8px;
    li { font-size: 13px; color: $color-text-secondary; display: flex; align-items: center; gap: 8px;
      &::before { content: '✓'; color: $color-primary; font-weight: 700; }
    }
  }
}

.loading-center { display: flex; justify-content: center; padding: 60px; }
.required { color: $color-danger; }
</style>