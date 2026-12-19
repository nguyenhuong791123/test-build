<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="page-title">世帯管理</h1>
        <p class="text-text-secondary text-sm mt-1">世帯・保護者・生徒情報を一元管理します</p>
      </div>
      <div class="flex gap-3">
        <button @click="showCreateModal = true" class="btn-primary flex items-center gap-2">
          ＋ 世帯を新規作成
        </button>
        <button @click="exportCSV" class="btn-secondary flex items-center gap-2">📥 エクスポート</button>
      </div>
    </div>

    <!-- 検索・フィルター -->
    <div class="card">
      <div class="flex flex-wrap gap-3">
        <input v-model="search" type="text" class="form-input w-72"
          placeholder="世帯名・保護者名・電話番号で検索" @keyup.enter="fetchData" />
        <button @click="fetchData" class="btn-primary">検索</button>
        <button @click="search = ''; fetchData()" class="btn-ghost">クリア</button>
      </div>
    </div>

    <!-- 一覧テーブル -->
    <div class="table-container">
      <table class="w-full">
        <thead>
          <tr class="border-b border-border">
            <th class="table-header">世帯名</th>
            <th class="table-header">ブランド</th>
            <th class="table-header">校舎</th>
            <th class="table-header">メンバー数</th>
            <th class="table-header">退塾リスク</th>
            <th class="table-header">登録日</th>
            <th class="table-header"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="7" class="table-cell text-center text-text-secondary py-12">読み込み中...</td>
          </tr>
          <tr v-else-if="households.length === 0">
            <td colspan="7" class="table-cell text-center text-text-secondary py-12">世帯が見つかりません</td>
          </tr>
          <tr v-for="h in households" :key="h.id" class="table-row">
            <td class="table-cell font-medium">{{ h.name }}</td>
            <td class="table-cell">
              <span class="badge-info">{{ h.brand }}</span>
            </td>
            <td class="table-cell text-text-secondary">{{ h.school }}</td>
            <td class="table-cell text-center">{{ h.member_count }}名</td>
            <td class="table-cell">
              <span v-if="h.churn_risk_level" :class="riskBadge(h.churn_risk_level)">
                {{ riskLabel(h.churn_risk_level) }} ({{ Math.round(h.churn_risk_score * 100) }}%)
              </span>
              <span v-else class="text-text-secondary text-xs">未評価</span>
            </td>
            <td class="table-cell text-text-secondary text-sm">{{ formatDate(h.created_at) }}</td>
            <td class="table-cell">
              <router-link :to="`/households/${h.id}`" class="text-primary text-sm hover:underline">詳細 →</router-link>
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

    <!-- 新規作成モーダル -->
    <div v-if="showCreateModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
      <div class="bg-surface rounded-card shadow-subtle-md w-full max-w-md p-6">
        <h2 class="section-title mb-5">世帯を新規作成</h2>
        <div class="space-y-4">
          <div>
            <label class="form-label">世帯名 <span class="text-danger">*</span></label>
            <input v-model="form.name" type="text" class="form-input" placeholder="例：田中 世帯" />
          </div>
          <div>
            <label class="form-label">ブランド</label>
            <select v-model="form.brand" class="form-select">
              <option>J PREP</option>
              <option>Kids A+</option>
              <option>Sunnyside</option>
            </select>
          </div>
          <div>
            <label class="form-label">校舎</label>
            <input v-model="form.school" type="text" class="form-input" placeholder="例：渋谷校" />
          </div>
          <div>
            <label class="form-label">備考</label>
            <textarea v-model="form.notes" class="form-input h-20 resize-none"></textarea>
          </div>
        </div>
        <div class="flex justify-end gap-3 mt-6">
          <button @click="showCreateModal = false" class="btn-ghost">キャンセル</button>
          <button @click="createHousehold" class="btn-primary">作成する</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/api/client'

const router = useRouter()
const households = ref<any[]>([])
const loading = ref(false)
const search = ref('')
const meta = ref({ total: 0, page: 1, per_page: 20, last_page: 1 })
const showCreateModal = ref(false)
const form = ref({ name: '', brand: 'J PREP', school: '', notes: '' })

function riskBadge(level: string): string {
  const map: Record<string, string> = { high: 'badge-high', medium: 'badge-medium', low: 'badge-low' }
  return map[level] ?? 'badge-info'
}
function riskLabel(level: string): string {
  const map: Record<string, string> = { high: '高', medium: '中', low: '低' }
  return map[level] ?? level
}
function formatDate(dt: string): string {
  return new Date(dt).toLocaleDateString('ja-JP')
}

async function fetchData() {
  loading.value = true
  try {
    const res = await api.get('/households', { params: { search: search.value, page: meta.value.page } })
    households.value = res.data.data
    meta.value = res.data.meta
  } finally {
    loading.value = false
  }
}

function changePage(p: number) {
  meta.value.page = p
  fetchData()
}

async function createHousehold() {
  if (!form.value.name) return
  await api.post('/households', form.value)
  showCreateModal.value = false
  form.value = { name: '', brand: 'J PREP', school: '', notes: '' }
  fetchData()
}

async function exportCSV() {
  const res = await api.get('/leads/export', { responseType: 'blob' })
  const url = URL.createObjectURL(res.data)
  const a = document.createElement('a')
  a.href = url
  a.download = `households_${new Date().toISOString().slice(0, 10)}.csv`
  a.click()
}

onMounted(fetchData)
</script>