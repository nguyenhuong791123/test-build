<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="page-title">体験・入塾手続管理</h1>
        <p class="text-text-secondary text-sm mt-1">体験予約と自動フォローワークフローを管理します</p>
      </div>
      <div class="flex gap-3">
        <button @click="showCreateModal = true" class="btn-primary">＋ 体験予約を登録</button>
        <button @click="sendLineBulk" class="btn-secondary">💬 LINE一括送信</button>
        <button @click="exportData" class="btn-secondary">📥 エクスポート</button>
      </div>
    </div>

    <!-- 検索 -->
    <div class="card">
      <div class="flex gap-3 flex-wrap">
        <input v-model="search" type="text" class="form-input w-72" placeholder="生徒名・保護者名で検索" @keyup.enter="fetchData" />
        <select v-model="filterStatus" class="form-select w-36">
          <option value="">全ステータス</option>
          <option>予約済み</option><option>参加済み</option><option>キャンセル</option><option>入塾</option>
        </select>
        <button @click="fetchData" class="btn-primary">検索</button>
      </div>
    </div>

    <!-- 一覧 -->
    <div class="table-container">
      <table class="w-full">
        <thead>
          <tr class="border-b border-border">
            <th class="table-header"><input type="checkbox" @change="toggleAll" class="accent-primary" /></th>
            <th class="table-header">生徒名</th>
            <th class="table-header">保護者名</th>
            <th class="table-header">ブランド / 校舎</th>
            <th class="table-header">体験日</th>
            <th class="table-header">ステータス</th>
            <th class="table-header">フォロー進捗</th>
            <th class="table-header">操作</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading"><td colspan="8" class="table-cell text-center py-12 text-text-secondary">読み込み中...</td></tr>
          <tr v-else-if="trials.length === 0"><td colspan="8" class="table-cell text-center py-12 text-text-secondary">データがありません</td></tr>
          <tr v-for="t in filteredTrials" :key="t.id" class="table-row">
            <td class="table-cell"><input type="checkbox" v-model="selected" :value="t.id" class="accent-primary" /></td>
            <td class="table-cell font-medium">{{ t.student_name }}</td>
            <td class="table-cell text-text-secondary">{{ t.guardian_name }}</td>
            <td class="table-cell text-text-secondary">{{ t.brand }} / {{ t.school }}</td>
            <td class="table-cell">{{ t.trial_date }}</td>
            <td class="table-cell"><span :class="statusBadge(t.status)">{{ t.status }}</span></td>
            <td class="table-cell">
              <div class="flex gap-1.5">
                <span :class="t.day0_sent ? 'badge-info' : 'badge bg-border text-text-secondary'">Day0</span>
                <span :class="t.day2_sent ? 'badge-info' : 'badge bg-border text-text-secondary'">Day2</span>
                <span :class="t.day5_sent ? 'badge-info' : 'badge bg-border text-text-secondary'">Day5</span>
              </div>
            </td>
            <td class="table-cell">
              <select @change="updateStatus(t.id, ($event.target as HTMLSelectElement).value)" :value="t.status" class="text-xs border border-border rounded px-2 py-1 bg-surface">
                <option>予約済み</option><option>参加済み</option><option>キャンセル</option><option>入塾</option>
              </select>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ページネーション -->
    <div class="flex items-center justify-between">
      <p class="text-sm text-text-secondary">全 {{ meta.total }} 件 / {{ selected.length }}件選択中</p>
      <div class="flex gap-2">
        <button :disabled="meta.page <= 1" @click="changePage(meta.page - 1)" class="btn-ghost disabled:opacity-40">← 前へ</button>
        <span class="text-sm text-text-secondary self-center">{{ meta.page }} / {{ meta.last_page }}</span>
        <button :disabled="meta.page >= meta.last_page" @click="changePage(meta.page + 1)" class="btn-ghost disabled:opacity-40">次へ →</button>
      </div>
    </div>

    <!-- 登録モーダル -->
    <div v-if="showCreateModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
      <div class="bg-surface rounded-card shadow-subtle-md w-full max-w-md p-6">
        <h2 class="section-title mb-5">体験予約を登録</h2>
        <div class="space-y-4">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="form-label">生徒名 <span class="text-danger">*</span></label>
              <input v-model="form.student_name" type="text" class="form-input" placeholder="山田 花子" />
            </div>
            <div>
              <label class="form-label">保護者名</label>
              <input v-model="form.guardian_name" type="text" class="form-input" placeholder="山田 和子" />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="form-label">保護者メール</label>
              <input v-model="form.guardian_email" type="email" class="form-input" />
            </div>
            <div>
              <label class="form-label">保護者電話</label>
              <input v-model="form.guardian_phone" type="tel" class="form-input" />
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="form-label">ブランド</label>
              <select v-model="form.brand" class="form-select">
                <option>J PREP</option><option>Kids A+</option><option>Sunnyside</option>
              </select>
            </div>
            <div>
              <label class="form-label">校舎</label>
              <input v-model="form.school" type="text" class="form-input" placeholder="渋谷校" />
            </div>
          </div>
          <div>
            <label class="form-label">体験日 <span class="text-danger">*</span></label>
            <input v-model="form.trial_date" type="date" class="form-input" />
          </div>
        </div>
        <div class="flex justify-end gap-3 mt-6">
          <button @click="showCreateModal = false" class="btn-ghost">キャンセル</button>
          <button @click="createTrial" class="btn-primary">登録する</button>
        </div>
      </div>
    </div>

    <!-- 通知 -->
    <div v-if="toastMsg" class="fixed bottom-6 right-6 bg-primary text-white px-5 py-3 rounded-card shadow-subtle-md text-sm z-50">
      {{ toastMsg }}
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/api/client'

const trials = ref<any[]>([])
const loading = ref(false)
const search = ref('')
const filterStatus = ref('')
const selected = ref<number[]>([])
const meta = ref({ total: 0, page: 1, per_page: 20, last_page: 1 })
const showCreateModal = ref(false)
const toastMsg = ref('')
const form = ref({ student_name: '', guardian_name: '', guardian_email: '', guardian_phone: '', brand: 'J PREP', school: '', trial_date: '' })

const filteredTrials = computed(() =>
  trials.value.filter(t => {
    const ms = !search.value || t.student_name.includes(search.value) || t.guardian_name?.includes(search.value)
    const mst = !filterStatus.value || t.status === filterStatus.value
    return ms && mst
  })
)

function statusBadge(s: string): string {
  const m: Record<string, string> = { 予約済み: 'badge-info', 参加済み: 'badge bg-success-light text-success', キャンセル: 'badge bg-border text-text-secondary', 入塾: 'badge bg-success-light text-success font-semibold' }
  return m[s] ?? 'badge-info'
}

function toggleAll(e: Event) {
  selected.value = (e.target as HTMLInputElement).checked ? filteredTrials.value.map(t => t.id) : []
}

function showToast(msg: string) {
  toastMsg.value = msg
  setTimeout(() => toastMsg.value = '', 3000)
}

async function fetchData() {
  loading.value = true
  try {
    const res = await api.get('/trials', { params: { search: search.value, page: meta.value.page } })
    trials.value = res.data.data
    meta.value = res.data.meta
  } finally {
    loading.value = false
  }
}

function changePage(p: number) { meta.value.page = p; fetchData() }

async function updateStatus(id: number, status: string) {
  await api.put(`/trials/${id}`, { status })
  fetchData()
}

async function createTrial() {
  if (!form.value.student_name || !form.value.trial_date) return
  await api.post('/trials', form.value)
  showCreateModal.value = false
  form.value = { student_name: '', guardian_name: '', guardian_email: '', guardian_phone: '', brand: 'J PREP', school: '', trial_date: '' }
  fetchData()
}

async function sendLineBulk() {
  if (selected.value.length === 0) { showToast('送信対象を選択してください'); return }
  await api.post('/trials/send-line', { ids: selected.value })
  showToast(`${selected.value.length}件にLINEメッセージを送信しました`)
  selected.value = []
}

async function exportData() {
  const res = await api.get('/leads/export', { responseType: 'blob' })
  const url = URL.createObjectURL(res.data)
  const a = document.createElement('a')
  a.href = url; a.download = `trials_${new Date().toISOString().slice(0,10)}.csv`; a.click()
}

onMounted(fetchData)
</script>