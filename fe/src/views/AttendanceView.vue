<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="page-title">出席・振替管理</h1>
        <p class="text-text-secondary text-sm mt-1">生徒の出席記録と欠席超過アラートを確認します</p>
      </div>
      <div class="flex gap-3">
        <button @click="showCreateModal = true" class="btn-primary">＋ 出席を記録</button>
        <button @click="sendReminders" class="btn-secondary">🔔 リマインダー送信</button>
        <button class="btn-secondary">📥 エクスポート</button>
      </div>
    </div>

    <!-- 欠席超過アラート -->
    <div v-if="alerts.length > 0" class="card border-l-4 border-danger">
      <h3 class="text-sm font-semibold text-danger mb-3">⚠️ 欠席超過アラート（過去30日間に3回以上欠席）</h3>
      <div class="flex flex-wrap gap-2">
        <div v-for="a in alerts" :key="a.name"
          class="flex items-center gap-2 bg-danger-light px-3 py-2 rounded-btn">
          <span class="text-sm font-medium text-danger">{{ a.name }}</span>
          <span class="badge-high">{{ a.absence_count }}回欠席</span>
        </div>
      </div>
    </div>

    <!-- フィルター -->
    <div class="card">
      <div class="flex gap-3 flex-wrap">
        <select v-model="filterStatus" class="form-select w-36">
          <option value="">全ステータス</option>
          <option>出席</option><option>欠席</option><option>振替</option>
        </select>
        <input v-model="filterDate" type="date" class="form-input w-44" />
        <button @click="fetchData" class="btn-primary">絞り込み</button>
        <button @click="filterStatus = ''; filterDate = ''; fetchData()" class="btn-ghost">クリア</button>
      </div>
    </div>

    <!-- テーブル -->
    <div class="table-container">
      <table class="w-full">
        <thead>
          <tr class="border-b border-border">
            <th class="table-header"><input type="checkbox" @change="toggleAll" class="accent-primary" /></th>
            <th class="table-header">生徒名</th>
            <th class="table-header">授業日</th>
            <th class="table-header">ステータス</th>
            <th class="table-header">備考</th>
            <th class="table-header">操作</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading"><td colspan="6" class="table-cell text-center py-12 text-text-secondary">読み込み中...</td></tr>
          <tr v-else-if="records.length === 0"><td colspan="6" class="table-cell text-center py-12 text-text-secondary">データがありません</td></tr>
          <tr v-for="r in records" :key="r.id" class="table-row">
            <td class="table-cell"><input type="checkbox" v-model="selected" :value="r.id" class="accent-primary" /></td>
            <td class="table-cell font-medium">{{ r.student_name }}</td>
            <td class="table-cell">{{ r.lesson_date }}</td>
            <td class="table-cell">
              <span :class="statusBadge(r.status)">{{ r.status }}</span>
            </td>
            <td class="table-cell text-text-secondary text-sm">{{ r.notes || '—' }}</td>
            <td class="table-cell">
              <select @change="updateRecord(r.id, ($event.target as HTMLSelectElement).value)" :value="r.status"
                class="text-xs border border-border rounded px-2 py-1 bg-surface">
                <option>出席</option><option>欠席</option><option>振替</option>
              </select>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ページネーション -->
    <div class="flex items-center justify-between">
      <p class="text-sm text-text-secondary">全 {{ meta.total }} 件</p>
      <div class="flex gap-2">
        <button :disabled="meta.page <= 1" @click="changePage(meta.page - 1)" class="btn-ghost disabled:opacity-40">← 前へ</button>
        <span class="text-sm text-text-secondary self-center">{{ meta.page }} / {{ meta.last_page }}</span>
        <button :disabled="meta.page >= meta.last_page" @click="changePage(meta.page + 1)" class="btn-ghost disabled:opacity-40">次へ →</button>
      </div>
    </div>

    <!-- 記録モーダル -->
    <div v-if="showCreateModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
      <div class="bg-surface rounded-card shadow-subtle-md w-full max-w-sm p-6">
        <h2 class="section-title mb-5">出席を記録</h2>
        <div class="space-y-4">
          <div>
            <label class="form-label">生徒ID</label>
            <input v-model.number="form.student_id" type="number" class="form-input" placeholder="生徒IDを入力" />
          </div>
          <div>
            <label class="form-label">授業日</label>
            <input v-model="form.lesson_date" type="date" class="form-input" />
          </div>
          <div>
            <label class="form-label">ステータス</label>
            <select v-model="form.status" class="form-select">
              <option>出席</option><option>欠席</option><option>振替</option>
            </select>
          </div>
          <div>
            <label class="form-label">備考</label>
            <input v-model="form.notes" type="text" class="form-input" />
          </div>
        </div>
        <div class="flex justify-end gap-3 mt-6">
          <button @click="showCreateModal = false" class="btn-ghost">キャンセル</button>
          <button @click="createRecord" class="btn-primary">記録する</button>
        </div>
      </div>
    </div>

    <div v-if="toastMsg" class="fixed bottom-6 right-6 bg-primary text-white px-5 py-3 rounded-card shadow-subtle-md text-sm z-50">
      {{ toastMsg }}
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/api/client'

const records = ref<any[]>([])
const alerts = ref<any[]>([])
const loading = ref(false)
const filterStatus = ref('')
const filterDate = ref('')
const selected = ref<number[]>([])
const meta = ref({ total: 0, page: 1, per_page: 20, last_page: 1 })
const showCreateModal = ref(false)
const toastMsg = ref('')
const form = ref({ student_id: 0, lesson_date: '', status: '出席', notes: '' })

function statusBadge(s: string): string {
  return { 出席: 'badge bg-success-light text-success', 欠席: 'badge-high', 振替: 'badge-medium' }[s] ?? 'badge-info'
}
function toggleAll(e: Event) {
  selected.value = (e.target as HTMLInputElement).checked ? records.value.map(r => r.id) : []
}
function showToast(msg: string) { toastMsg.value = msg; setTimeout(() => toastMsg.value = '', 3000) }

async function fetchData() {
  loading.value = true
  try {
    const res = await api.get('/attendance', { params: { page: meta.value.page } })
    records.value = res.data.data
    alerts.value = res.data.alerts
    meta.value = res.data.meta
  } finally { loading.value = false }
}

function changePage(p: number) { meta.value.page = p; fetchData() }

async function updateRecord(id: number, status: string) {
  await api.put(`/attendance/${id}`, { status })
  fetchData()
}

async function createRecord() {
  await api.post('/attendance', form.value)
  showCreateModal.value = false
  form.value = { student_id: 0, lesson_date: '', status: '出席', notes: '' }
  fetchData()
}

async function sendReminders() {
  if (alerts.value.length === 0) { showToast('欠席超過の生徒はいません'); return }
  try {
    await api.post('/attendance/send-reminder', { students: alerts.value.map(a => ({ name: a.name, email: 'guardian@example.com' })) })
    showToast(`${alerts.value.length}名にリマインダーを送信しました`)
  } catch (e: any) {
    showToast('送信に失敗しました: ' + (e.response?.data?.message ?? 'エラー'))
  }
}

onMounted(fetchData)
</script>