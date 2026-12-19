<template>
  <div class="p-6 space-y-6">
    <!-- ヘッダー -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="page-title">経営ダッシュボード</h1>
        <p class="text-text-secondary text-sm mt-1">全校舎のKPIをリアルタイムで確認できます</p>
      </div>
      <div class="flex items-center gap-3">
        <!-- フィルター -->
        <select v-model="selectedBrand" class="form-select w-36 py-2">
          <option value="">全ブランド</option>
          <option v-for="b in brands" :key="b" :value="b">{{ b }}</option>
        </select>
        <select v-model="selectedSchool" class="form-select w-36 py-2">
          <option value="">全校舎</option>
          <option v-for="s in filteredSchools" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
        <button @click="exportCSV" class="btn-secondary flex items-center gap-2">
          📥 CSVエクスポート
        </button>
      </div>
    </div>

    <!-- KPIサマリー -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="card">
        <div class="text-xs text-text-secondary mb-1">体験→入塾成約率</div>
        <div class="text-3xl font-bold text-primary">{{ data?.summary.trial_to_enrollment_rate ?? '--' }}%</div>
        <div class="text-xs mt-1" :class="diffClass(data?.summary.trial_to_enrollment_rate, data?.summary.trial_to_enrollment_rate_prev)">
          前月比 {{ diff(data?.summary.trial_to_enrollment_rate, data?.summary.trial_to_enrollment_rate_prev) }}pt
        </div>
      </div>
      <div class="card">
        <div class="text-xs text-text-secondary mb-1">退塾率（全校舎）</div>
        <div class="text-3xl font-bold text-warning">{{ data?.summary.churn_rate ?? '--' }}%</div>
        <div class="text-xs mt-1 text-success">
          前月比 {{ diff(data?.summary.churn_rate, data?.summary.churn_rate_prev) }}pt
        </div>
      </div>
      <div class="card">
        <div class="text-xs text-text-secondary mb-1">在籍生徒数（全校舎）</div>
        <div class="text-3xl font-bold text-text-primary">{{ data?.summary.total_students ?? '--' }}名</div>
        <div class="text-xs mt-1 text-success">
          前月比 +{{ (data?.summary.total_students ?? 0) - (data?.summary.total_students_prev ?? 0) }}名
        </div>
      </div>
      <div class="card">
        <div class="text-xs text-text-secondary mb-1">今月新規リード数</div>
        <div class="text-3xl font-bold text-text-primary">{{ data?.summary.new_leads_this_month ?? '--' }}件</div>
        <div class="text-xs mt-1 text-success">
          前月比 +{{ (data?.summary.new_leads_this_month ?? 0) - (data?.summary.new_leads_prev ?? 0) }}件
        </div>
      </div>
    </div>

    <!-- グラフ + リスク分布 + アラート -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- 入退塾トレンド -->
      <div class="lg:col-span-2 card">
        <div class="flex items-center justify-between mb-4">
          <h2 class="section-title">入塾・退塾トレンド（月別）</h2>
        </div>
        <div class="h-64">
          <Bar v-if="chartData" :data="chartData" :options="chartOptions" />
        </div>
      </div>

      <!-- 退塾リスク分布 -->
      <div class="card">
        <div class="flex items-center justify-between mb-4">
          <h2 class="section-title">退塾リスク分布</h2>
          <router-link to="/churn" class="text-xs text-primary hover:text-primary-dark">一覧を見る →</router-link>
        </div>
        <div class="space-y-3">
          <div class="flex items-center gap-3">
            <span class="badge-high w-16 justify-center">高</span>
            <div class="flex-1 bg-background rounded-full h-3 overflow-hidden">
              <div class="h-full bg-danger rounded-full transition-all"
                :style="{ width: riskPct('high') + '%' }"></div>
            </div>
            <span class="text-sm font-semibold text-danger w-10 text-right">{{ data?.churn_risk_distribution?.high ?? 0 }}名</span>
          </div>
          <div class="flex items-center gap-3">
            <span class="badge-medium w-16 justify-center">中</span>
            <div class="flex-1 bg-background rounded-full h-3 overflow-hidden">
              <div class="h-full bg-warning rounded-full transition-all"
                :style="{ width: riskPct('medium') + '%' }"></div>
            </div>
            <span class="text-sm font-semibold text-warning w-10 text-right">{{ data?.churn_risk_distribution?.medium ?? 0 }}名</span>
          </div>
          <div class="flex items-center gap-3">
            <span class="badge-low w-16 justify-center">低</span>
            <div class="flex-1 bg-background rounded-full h-3 overflow-hidden">
              <div class="h-full bg-success rounded-full transition-all"
                :style="{ width: riskPct('low') + '%' }"></div>
            </div>
            <span class="text-sm font-semibold text-success w-10 text-right">{{ data?.churn_risk_distribution?.low ?? 0 }}名</span>
          </div>
        </div>
        <div class="mt-6 pt-4 border-t border-border">
          <div class="text-xs text-text-secondary mb-2">合計在籍</div>
          <div class="text-2xl font-bold text-text-primary">{{ totalRisk }}名</div>
        </div>
      </div>
    </div>

    <!-- アラート + タスク -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- アラートパネル -->
      <div class="card">
        <h2 class="section-title mb-4">アラート</h2>
        <div class="space-y-2.5">
          <div v-for="alert in data?.alerts" :key="alert.id"
            class="flex items-start gap-3 p-3 rounded-btn"
            :class="alertBg(alert.type)">
            <span class="text-base mt-0.5">{{ alertIcon(alert.type) }}</span>
            <div class="flex-1 min-w-0">
              <p class="text-sm text-text-primary leading-snug">{{ alert.message }}</p>
              <p class="text-xs text-text-secondary mt-1">{{ formatDate(alert.created_at) }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- タスクパネル -->
      <div class="card">
        <h2 class="section-title mb-4">今日のタスク</h2>
        <div class="space-y-2.5">
          <div v-for="task in data?.tasks" :key="task.id"
            class="flex items-center gap-3 p-3 bg-background rounded-btn">
            <input type="checkbox" class="w-4 h-4 accent-primary cursor-pointer" />
            <div class="flex-1 min-w-0">
              <p class="text-sm text-text-primary font-medium">{{ task.title }}</p>
              <p class="text-xs text-text-secondary">期限: {{ task.due_date }}</p>
            </div>
            <span :class="priorityBadge(task.priority)">{{ priorityLabel(task.priority) }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Bar } from 'vue-chartjs'
import { Chart as ChartJS, CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend } from 'chart.js'
import api from '@/api/client'

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend)

const data = ref<any>(null)
const selectedBrand = ref('')
const selectedSchool = ref('')

const brands = computed(() => data.value?.brands ?? [])
const filteredSchools = computed(() =>
  selectedBrand.value
    ? (data.value?.schools ?? []).filter((s: any) => s.brand === selectedBrand.value)
    : (data.value?.schools ?? [])
)

const totalRisk = computed(() => {
  const d = data.value?.churn_risk_distribution
  return (d?.high ?? 0) + (d?.medium ?? 0) + (d?.low ?? 0)
})

const riskPct = (level: string) => {
  const d = data.value?.churn_risk_distribution
  if (!d || totalRisk.value === 0) return 0
  return Math.round((d[level] / totalRisk.value) * 100)
}

const chartData = computed(() => {
  const trend = data.value?.monthly_trend
  if (!trend) return null
  return {
    labels: trend.map((t: any) => t.month.slice(5) + '月'),
    datasets: [
      {
        label: '入塾数',
        data: trend.map((t: any) => t.enrollment),
        backgroundColor: '#3D7A5A',
        borderRadius: 6,
      },
      {
        label: '退塾数',
        data: trend.map((t: any) => t.churn),
        backgroundColor: '#B53A2F',
        borderRadius: 6,
      },
    ],
  }
})

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'top' as const },
  },
  scales: {
    y: { beginAtZero: true, grid: { color: '#E0DBD4' } },
    x: { grid: { display: false } },
  },
}

function diff(a?: number, b?: number): string {
  if (a === undefined || b === undefined) return '--'
  const d = +(a - b).toFixed(1)
  return d >= 0 ? `+${d}` : `${d}`
}

function diffClass(a?: number, b?: number): string {
  if (a === undefined || b === undefined) return 'text-text-secondary'
  return a >= b ? 'text-success' : 'text-danger'
}

function alertBg(type: string): string {
  const map: Record<string, string> = {
    danger: 'bg-danger-light',
    warning: 'bg-warning-light',
    info: 'bg-primary-light',
  }
  return map[type] ?? 'bg-background'
}

function alertIcon(type: string): string {
  const map: Record<string, string> = { danger: '🚨', warning: '⚠️', info: 'ℹ️' }
  return map[type] ?? '•'
}

function priorityBadge(p: string): string {
  const map: Record<string, string> = { high: 'badge-high', medium: 'badge-medium', low: 'badge-low' }
  return map[p] ?? 'badge-info'
}

function priorityLabel(p: string): string {
  const map: Record<string, string> = { high: '高', medium: '中', low: '低' }
  return map[p] ?? p
}

function formatDate(dt: string): string {
  return new Date(dt).toLocaleString('ja-JP', { month: 'numeric', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}

async function exportCSV() {
  const res = await api.get('/dashboard/export', { responseType: 'blob' })
  const url = URL.createObjectURL(res.data)
  const a = document.createElement('a')
  a.href = url
  a.download = `dashboard_${new Date().toISOString().slice(0, 10)}.csv`
  a.click()
}

onMounted(async () => {
  const res = await api.get('/dashboard')
  data.value = res.data
})
</script>