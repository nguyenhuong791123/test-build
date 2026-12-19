<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="page-title">退塾予兆検知・次善アクション（NBA）</h1>
        <p class="text-text-secondary text-sm mt-1">LightGBMモデルによる退塾リスク予測と対応提案</p>
      </div>
      <div class="flex gap-3">
        <button @click="bulkCreateTasks" :disabled="selected.length === 0" class="btn-primary disabled:opacity-50">
          📋 選択生徒にタスクを一括作成 ({{ selected.length }})
        </button>
        <button @click="exportCSV" class="btn-secondary">📥 エクスポート</button>
      </div>
    </div>

    <!-- リスク別サマリー -->
    <div class="grid grid-cols-3 gap-4">
      <div class="card border-l-4 border-danger cursor-pointer" :class="{ 'ring-2 ring-danger': filterLevel === 'high' }" @click="setFilter('high')">
        <div class="text-xs text-text-secondary mb-1">退塾リスク 高</div>
        <div class="text-3xl font-bold text-danger">{{ summary.high ?? 0 }}</div>
        <div class="text-xs text-text-secondary mt-1">名 (即時対応必要)</div>
      </div>
      <div class="card border-l-4 border-warning cursor-pointer" :class="{ 'ring-2 ring-warning': filterLevel === 'medium' }" @click="setFilter('medium')">
        <div class="text-xs text-text-secondary mb-1">退塾リスク 中</div>
        <div class="text-3xl font-bold text-warning">{{ summary.medium ?? 0 }}</div>
        <div class="text-xs text-text-secondary mt-1">名 (近日中に対応)</div>
      </div>
      <div class="card border-l-4 border-success cursor-pointer" :class="{ 'ring-2 ring-success': filterLevel === 'low' }" @click="setFilter('low')">
        <div class="text-xs text-text-secondary mb-1">退塾リスク 低</div>
        <div class="text-3xl font-bold text-success">{{ summary.low ?? 0 }}</div>
        <div class="text-xs text-text-secondary mt-1">名 (定期モニタリング)</div>
      </div>
    </div>

    <!-- NBA提案 -->
    <div v-if="nba.length > 0" class="card">
      <h2 class="section-title mb-4">🤖 AI次善アクション提案</h2>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div v-for="n in nba" :key="n.action" class="p-4 bg-primary-light rounded-btn">
          <div class="text-sm font-semibold text-primary mb-1">📋 {{ n.action }}</div>
          <div class="text-xs text-text-secondary">{{ n.reason }}</div>
        </div>
      </div>
    </div>

    <!-- SHAPウォーターフォール -->
    <div class="card">
      <h2 class="section-title mb-4">リスク要因の重要度（SHAP）</h2>
      <div class="space-y-2.5">
        <div v-for="f in shapFactors" :key="f.feature" class="flex items-center gap-3">
          <span class="text-sm text-text-secondary w-32 text-right flex-shrink-0">{{ f.feature }}</span>
          <div class="flex-1 flex items-center gap-1">
            <div v-if="f.value > 0" class="flex-1 flex justify-start">
              <div class="h-5 rounded-r-sm bg-danger transition-all flex items-center px-2"
                :style="{ width: Math.abs(f.value) * 200 + 'px', maxWidth: '100%' }">
                <span class="text-xs text-white font-mono">+{{ f.value.toFixed(2) }}</span>
              </div>
            </div>
            <div v-else class="flex-1 flex justify-end">
              <div class="h-5 rounded-l-sm bg-success transition-all flex items-center px-2"
                :style="{ width: Math.abs(f.value) * 200 + 'px', maxWidth: '100%' }">
                <span class="text-xs text-white font-mono">{{ f.value.toFixed(2) }}</span>
              </div>
            </div>
          </div>
          <span class="text-xs text-text-secondary w-16 flex-shrink-0" :class="f.value > 0 ? 'text-danger' : 'text-success'">
            {{ f.value > 0 ? '退塾↑' : '退塾↓' }}
          </span>
        </div>
      </div>
      <div class="flex justify-center gap-6 mt-4 text-xs text-text-secondary">
        <span class="flex items-center gap-1"><span class="w-3 h-3 bg-danger rounded-sm"></span>退塾リスク上昇要因</span>
        <span class="flex items-center gap-1"><span class="w-3 h-3 bg-success rounded-sm"></span>退塾リスク低下要因</span>
      </div>
    </div>

    <!-- リスト -->
    <div class="table-container">
      <table class="w-full">
        <thead>
          <tr class="border-b border-border">
            <th class="table-header"><input type="checkbox" @change="toggleAll" class="accent-primary" /></th>
            <th class="table-header">世帯名</th>
            <th class="table-header">ブランド</th>
            <th class="table-header">校舎</th>
            <th class="table-header">リスクスコア</th>
            <th class="table-header">レベル</th>
            <th class="table-header">操作</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading"><td colspan="7" class="table-cell text-center py-12 text-text-secondary">読み込み中...</td></tr>
          <tr v-for="h in households" :key="h.id" class="table-row">
            <td class="table-cell"><input type="checkbox" v-model="selected" :value="h.id" class="accent-primary" /></td>
            <td class="table-cell font-medium">{{ h.name }}</td>
            <td class="table-cell text-text-secondary">{{ h.brand }}</td>
            <td class="table-cell text-text-secondary">{{ h.school }}</td>
            <td class="table-cell">
              <div class="flex items-center gap-2">
                <div class="w-20 bg-background rounded-full h-2">
                  <div class="h-full rounded-full" :class="scoreBarColor(h.churn_risk_level)"
                    :style="{ width: Math.round(h.churn_risk_score * 100) + '%' }"></div>
                </div>
                <span class="text-sm font-mono font-semibold">{{ Math.round(h.churn_risk_score * 100) }}</span>
              </div>
            </td>
            <td class="table-cell">
              <span :class="riskBadge(h.churn_risk_level)">{{ riskLabel(h.churn_risk_level) }}</span>
            </td>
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

    <div v-if="toastMsg" class="fixed bottom-6 right-6 bg-primary text-white px-5 py-3 rounded-card shadow-subtle-md text-sm z-50">
      {{ toastMsg }}
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/api/client'

const households = ref<any[]>([])
const summary = ref<any>({})
const nba = ref<any[]>([])
const loading = ref(false)
const filterLevel = ref('')
const selected = ref<number[]>([])
const meta = ref({ total: 0, page: 1, per_page: 20, last_page: 1 })
const toastMsg = ref('')

const shapFactors = [
  { feature: '欠席回数', value: 0.42 },
  { feature: '振替未消化', value: 0.28 },
  { feature: '面談未実施日数', value: 0.18 },
  { feature: '支払遅延回数', value: 0.08 },
  { feature: '在籍月数', value: -0.12 },
  { feature: '成績向上実績', value: -0.20 },
]

function riskBadge(l: string) { return { high: 'badge-high', medium: 'badge-medium', low: 'badge-low' }[l] ?? 'badge-info' }
function riskLabel(l: string) { return { high: '高リスク', medium: '中リスク', low: '低リスク' }[l] ?? l }
function scoreBarColor(l: string) { return { high: 'bg-danger', medium: 'bg-warning', low: 'bg-success' }[l] ?? 'bg-primary' }
function toggleAll(e: Event) { selected.value = (e.target as HTMLInputElement).checked ? households.value.map(h => h.id) : [] }
function showToast(msg: string) { toastMsg.value = msg; setTimeout(() => toastMsg.value = '', 3000) }

function setFilter(level: string) {
  filterLevel.value = filterLevel.value === level ? '' : level
  meta.value.page = 1
  fetchData()
}

async function fetchData() {
  loading.value = true
  try {
    const res = await api.get('/churn', { params: { risk_level: filterLevel.value, page: meta.value.page } })
    households.value = res.data.data
    summary.value = res.data.summary
    nba.value = res.data.nba
    meta.value = res.data.meta
  } finally { loading.value = false }
}

function changePage(p: number) { meta.value.page = p; fetchData() }

async function bulkCreateTasks() {
  if (selected.value.length === 0) return
  await api.post('/churn/bulk-task', { household_ids: selected.value, task_title: '退塾リスク対応・保護者フォロー' })
  showToast(`${selected.value.length}件のタスクを作成しました`)
  selected.value = []
}

async function exportCSV() {
  const res = await api.get('/churn/export', { responseType: 'blob' })
  const url = URL.createObjectURL(res.data)
  const a = document.createElement('a')
  a.href = url; a.download = `churn_risk_${new Date().toISOString().slice(0,10)}.csv`; a.click()
}

onMounted(fetchData)
</script>