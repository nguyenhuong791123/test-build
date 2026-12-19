<template>
  <div class="p-6 space-y-6">
    <div>
      <h1 class="page-title">システム設定</h1>
      <p class="text-text-secondary text-sm mt-1">ユーザー管理・監査ログ・データ設定</p>
    </div>

    <!-- タブ -->
    <div class="flex gap-2 border-b border-border">
      <button v-for="tab in tabs" :key="tab.key" @click="activeTab = tab.key"
        class="px-4 py-2.5 text-sm font-medium transition-colors border-b-2 -mb-px"
        :class="activeTab === tab.key ? 'text-primary border-primary' : 'text-text-secondary border-transparent hover:text-text-primary'">
        {{ tab.label }}
      </button>
    </div>

    <!-- ユーザー管理 -->
    <div v-if="activeTab === 'users'" class="space-y-4">
      <div class="flex justify-between items-center">
        <h2 class="section-title">ユーザー一覧</h2>
        <button @click="showInviteModal = true" class="btn-primary">＋ ユーザーを招待</button>
      </div>
      <div class="table-container">
        <table class="w-full">
          <thead>
            <tr class="border-b border-border">
              <th class="table-header">氏名</th>
              <th class="table-header">メールアドレス</th>
              <th class="table-header">ロール</th>
              <th class="table-header">ステータス</th>
              <th class="table-header">登録日</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="usersLoading"><td colspan="5" class="table-cell text-center py-8 text-text-secondary">読み込み中...</td></tr>
            <tr v-for="u in users" :key="u.id" class="table-row">
              <td class="table-cell font-medium">{{ u.name }}</td>
              <td class="table-cell text-text-secondary">{{ u.email }}</td>
              <td class="table-cell"><span class="badge-info">{{ roleLabel(u.role) }}</span></td>
              <td class="table-cell">
                <span :class="u.is_active ? 'badge bg-success-light text-success' : 'badge bg-border text-text-secondary'">
                  {{ u.is_active ? '有効' : '無効' }}
                </span>
              </td>
              <td class="table-cell text-text-secondary text-sm">{{ formatDate(u.created_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- 監査ログ -->
    <div v-if="activeTab === 'audit'" class="space-y-4">
      <div class="flex justify-between items-center">
        <div>
          <h2 class="section-title">PII閲覧・マスキング解除監査ログ</h2>
          <p class="text-xs text-text-secondary mt-1">5年間改ざん不可で保管されます</p>
        </div>
        <button @click="exportAuditLogs" class="btn-secondary">📥 監査ログをエクスポート</button>
      </div>
      <div class="table-container">
        <table class="w-full">
          <thead>
            <tr class="border-b border-border">
              <th class="table-header">日時</th>
              <th class="table-header">ユーザー</th>
              <th class="table-header">アクション</th>
              <th class="table-header">対象</th>
              <th class="table-header">詳細</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="auditLoading"><td colspan="5" class="table-cell text-center py-8 text-text-secondary">読み込み中...</td></tr>
            <tr v-for="log in auditLogs" :key="log.id" class="table-row">
              <td class="table-cell text-sm text-text-secondary">{{ formatDt(log.created_at) }}</td>
              <td class="table-cell font-medium">{{ log.user_name }}</td>
              <td class="table-cell">
                <span class="badge-info">{{ log.action }}</span>
              </td>
              <td class="table-cell text-text-secondary">{{ log.target }}</td>
              <td class="table-cell text-text-secondary text-sm">{{ log.detail }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="flex items-center justify-between">
        <p class="text-sm text-text-secondary">全 {{ auditMeta.total }} 件</p>
        <div class="flex gap-2">
          <button :disabled="auditMeta.page <= 1" @click="changeAuditPage(auditMeta.page - 1)" class="btn-ghost disabled:opacity-40">← 前へ</button>
          <span class="text-sm text-text-secondary self-center">{{ auditMeta.page }} / {{ auditMeta.last_page }}</span>
          <button :disabled="auditMeta.page >= auditMeta.last_page" @click="changeAuditPage(auditMeta.page + 1)" class="btn-ghost disabled:opacity-40">次へ →</button>
        </div>
      </div>
    </div>

    <!-- データインポート -->
    <div v-if="activeTab === 'import'" class="space-y-4">
      <h2 class="section-title">データインポート</h2>
      <div class="card">
        <div class="text-center py-12">
          <div class="text-5xl mb-4">📂</div>
          <p class="text-text-secondary">CSVファイルをドラッグ＆ドロップ、またはクリックしてアップロード</p>
          <button class="btn-primary mt-4">ファイルを選択</button>
          <p class="text-xs text-text-secondary mt-3">対応形式：CSV / Excel (.xlsx)</p>
        </div>
      </div>
    </div>

    <!-- 招待モーダル -->
    <div v-if="showInviteModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
      <div class="bg-surface rounded-card shadow-subtle-md w-full max-w-md p-6">
        <h2 class="section-title mb-5">ユーザーを招待</h2>
        <div class="space-y-4">
          <div>
            <label class="form-label">氏名</label>
            <input v-model="inviteForm.name" type="text" class="form-input" placeholder="山田 太郎" />
          </div>
          <div>
            <label class="form-label">メールアドレス <span class="text-danger">*</span></label>
            <input v-model="inviteForm.email" type="email" class="form-input" placeholder="staff@jprep.jp" />
          </div>
          <div>
            <label class="form-label">ロール</label>
            <select v-model="inviteForm.role" class="form-select">
              <option value="admin">管理者</option>
              <option value="manager">校舎長</option>
              <option value="staff">スタッフ</option>
              <option value="teacher">講師</option>
            </select>
          </div>
        </div>
        <div v-if="inviteSuccess" class="mt-3 p-3 bg-success-light rounded-btn text-success text-sm">
          {{ inviteSuccess }}
        </div>
        <div v-if="inviteError" class="mt-3 p-3 bg-danger-light rounded-btn text-danger text-sm">
          {{ inviteError }}
        </div>
        <div class="flex justify-end gap-3 mt-6">
          <button @click="closeInvite" class="btn-ghost">キャンセル</button>
          <button @click="inviteUser" :disabled="inviting" class="btn-primary disabled:opacity-50">
            {{ inviting ? '送信中...' : '招待メールを送信' }}
          </button>
        </div>
      </div>
    </div>

    <div v-if="toastMsg" class="fixed bottom-6 right-6 bg-primary text-white px-5 py-3 rounded-card shadow-subtle-md text-sm z-50">
      {{ toastMsg }}
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch } from 'vue'
import api from '@/api/client'

const activeTab = ref('users')
const tabs = [
  { key: 'users', label: 'ユーザー管理' },
  { key: 'audit', label: 'PIIアクセス監査ログ' },
  { key: 'import', label: 'データインポート' },
]

const users = ref<any[]>([])
const usersLoading = ref(false)
const auditLogs = ref<any[]>([])
const auditLoading = ref(false)
const auditMeta = ref({ total: 0, page: 1, per_page: 20, last_page: 1 })
const showInviteModal = ref(false)
const inviteForm = ref({ name: '', email: '', role: 'staff' })
const inviting = ref(false)
const inviteSuccess = ref('')
const inviteError = ref('')
const toastMsg = ref('')

const roleLabels: Record<string, string> = { admin: '管理者', manager: '校舎長', staff: 'スタッフ', teacher: '講師' }
function roleLabel(r: string) { return roleLabels[r] ?? r }
function formatDate(dt: string) { return new Date(dt).toLocaleDateString('ja-JP') }
function formatDt(dt: string) { return new Date(dt).toLocaleString('ja-JP', { month: 'numeric', day: 'numeric', hour: '2-digit', minute: '2-digit' }) }
function showToast(msg: string) { toastMsg.value = msg; setTimeout(() => toastMsg.value = '', 3000) }

async function fetchUsers() {
  usersLoading.value = true
  try { const res = await api.get('/settings/users'); users.value = res.data.data }
  finally { usersLoading.value = false }
}

async function fetchAuditLogs() {
  auditLoading.value = true
  try {
    const res = await api.get('/settings/audit-logs', { params: { page: auditMeta.value.page } })
    auditLogs.value = res.data.data
    auditMeta.value = res.data.meta
  } finally { auditLoading.value = false }
}

function changeAuditPage(p: number) { auditMeta.value.page = p; fetchAuditLogs() }

async function inviteUser() {
  inviteSuccess.value = ''
  inviteError.value = ''
  if (!inviteForm.value.email) { inviteError.value = 'メールアドレスを入力してください'; return }
  inviting.value = true
  try {
    const res = await api.post('/settings/users/invite', inviteForm.value)
    inviteSuccess.value = res.data.message
    fetchUsers()
  } catch (e: any) {
    inviteError.value = e.response?.data?.error ?? '招待に失敗しました'
  } finally { inviting.value = false }
}

function closeInvite() {
  showInviteModal.value = false
  inviteForm.value = { name: '', email: '', role: 'staff' }
  inviteSuccess.value = ''
  inviteError.value = ''
}

async function exportAuditLogs() {
  const res = await api.get('/settings/audit-logs/export', { responseType: 'blob' })
  const url = URL.createObjectURL(res.data)
  const a = document.createElement('a')
  a.href = url; a.download = `audit_logs_${new Date().toISOString().slice(0,10)}.csv`; a.click()
}

watch(activeTab, (tab) => {
  if (tab === 'users' && users.value.length === 0) fetchUsers()
  if (tab === 'audit') fetchAuditLogs()
})

onMounted(fetchUsers)
</script>