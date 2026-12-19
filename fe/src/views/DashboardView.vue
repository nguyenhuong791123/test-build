<template>
  <AppLayout>
    <div class="dashboard">
      <!-- フィルター -->
      <div class="filter-bar card mb-6">
        <div class="filter-bar__inner">
          <select v-model="selectedBrand" class="form-select" style="width:160px" @change="loadData">
            <option value="">全ブランド</option>
            <option value="J PREP">J PREP</option>
            <option value="Sunnyside">Sunnyside</option>
            <option value="Kids A+">Kids A+</option>
          </select>
          <select v-model="selectedBranch" class="form-select" style="width:160px" @change="loadData">
            <option value="">全校舎</option>
            <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
          <button class="btn btn--secondary" @click="exportCsv">
            📥 CSVエクスポート
          </button>
        </div>
      </div>

      <!-- KPIカード -->
      <div class="kpi-grid">
        <div class="kpi-card card">
          <div class="kpi-card__label">在籍生徒数（全校舎）</div>
          <div class="kpi-card__value">{{ kpi.total_students?.toLocaleString() ?? '—' }}</div>
          <div class="kpi-card__sub">名</div>
        </div>
        <div class="kpi-card card">
          <div class="kpi-card__label">今月新規リード数</div>
          <div class="kpi-card__value">{{ kpi.new_leads ?? '—' }}</div>
          <div class="kpi-card__sub">件</div>
        </div>
        <div class="kpi-card card">
          <div class="kpi-card__label">体験→入塾成約率</div>
          <div class="kpi-card__value" :class="kpi.conversion_rate >= 75 ? 'text-primary' : 'text-warning'">
            {{ kpi.conversion_rate ?? '—' }}%
          </div>
          <div class="kpi-card__sub">目標: 75%</div>
        </div>
        <div class="kpi-card card">
          <div class="kpi-card__label">退塾率（今月）</div>
          <div class="kpi-card__value" :class="kpi.churn_rate <= 5 ? 'text-primary' : 'text-danger'">
            {{ kpi.churn_rate ?? '—' }}%
          </div>
          <div class="kpi-card__sub">目標: 25%削減</div>
        </div>
      </div>

      <!-- グラフエリア -->
      <div class="charts-row">
        <!-- 入塾・退塾トレンド -->
        <div class="card chart-card">
          <h3 class="chart-title">入塾・退塾トレンド（月別）</h3>
          <Line v-if="trendChartData" :data="trendChartData" :options="trendOptions" />
          <div v-else class="chart-loading"><div class="spinner"></div></div>
        </div>

        <!-- 退塾リスク分布 -->
        <div class="card chart-card chart-card--sm">
          <h3 class="chart-title">退塾リスク分布</h3>
          <Doughnut v-if="riskChartData" :data="riskChartData" :options="riskOptions" />
          <div v-else class="chart-loading"><div class="spinner"></div></div>
          <div class="risk-legend" v-if="riskData">
            <div class="risk-legend__item">
              <span class="badge badge--danger">高</span>
              <span>{{ riskData.high }}名</span>
            </div>
            <div class="risk-legend__item">
              <span class="badge badge--warning">中</span>
              <span>{{ riskData.medium }}名</span>
            </div>
            <div class="risk-legend__item">
              <span class="badge badge--success">低</span>
              <span>{{ riskData.low }}名</span>
            </div>
          </div>
          <div class="mt-4">
            <router-link to="/churn" class="btn btn--secondary" style="width:100%;justify-content:center;font-size:13px">
              退塾リスク一覧を見る →
            </router-link>
          </div>
        </div>
      </div>

      <!-- アラート・タスクパネル -->
      <div class="card alerts-panel" v-if="alerts.length">
        <h3 class="chart-title">⚠️ アラート・要対応タスク</h3>
        <div class="alert-list">
          <div
            v-for="(alert, i) in alerts"
            :key="i"
            :class="`alert-item alert-item--${alert.type}`"
          >
            <span>{{ alert.type === 'danger' ? '🔴' : '🟡' }}</span>
            <span>{{ alert.message }}</span>
            <router-link :to="alert.link" class="btn btn--sm btn--secondary">確認</router-link>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import AppLayout from '@/components/layout/AppLayout.vue'
import { Line, Doughnut } from 'vue-chartjs'
import {
  Chart as ChartJS, CategoryScale, LinearScale, PointElement,
  LineElement, Title, Tooltip, Legend, ArcElement
} from 'chart.js'
import api from '@/api/client'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, ArcElement)

const selectedBrand = ref('')
const selectedBranch = ref('')
const kpi = ref<any>({})
const riskData = ref<any>(null)
const monthlyTrend = ref<any[]>([])
const alerts = ref<any[]>([])
const branches = ref<any[]>([])
const loading = ref(false)

const trendChartData = computed(() => {
  if (!monthlyTrend.value.length) return null
  return {
    labels: monthlyTrend.value.map(m => m.month),
    datasets: [
      { label: '入塾', data: monthlyTrend.value.map(m => m.enrolled), borderColor: '#3D7A5A', backgroundColor: 'rgba(61,122,90,0.1)', tension: 0.4, fill: true },
      { label: '退塾', data: monthlyTrend.value.map(m => m.withdrawn), borderColor: '#B53A2F', backgroundColor: 'rgba(181,58,47,0.1)', tension: 0.4, fill: true },
    ],
  }
})

const trendOptions = {
  responsive: true,
  plugins: { legend: { position: 'top' as const } },
  scales: { y: { beginAtZero: true } },
}

const riskChartData = computed(() => {
  if (!riskData.value) return null
  return {
    labels: ['高リスク', '中リスク', '低リスク'],
    datasets: [{
      data: [riskData.value.high, riskData.value.medium, riskData.value.low],
      backgroundColor: ['#B53A2F', '#C87941', '#3D7A5A'],
      borderWidth: 2,
      borderColor: '#fff',
    }],
  }
})

const riskOptions = {
  responsive: true,
  plugins: { legend: { display: false } },
  cutout: '65%',
}

async function loadData() {
  loading.value = true
  try {
    const params: any = {}
    if (selectedBrand.value) params.brand = selectedBrand.value
    if (selectedBranch.value) params.branch_id = selectedBranch.value
    const res = await api.get('/dashboard', { params })
    kpi.value = res.data.kpi
    riskData.value = res.data.risk_distribution
    monthlyTrend.value = res.data.monthly_trend
    alerts.value = res.data.alerts
    branches.value = res.data.branches
  } finally {
    loading.value = false
  }
}

function exportCsv() {
  const rows = [
    ['指標', '値'],
    ['在籍生徒数', kpi.value.total_students],
    ['今月新規リード数', kpi.value.new_leads],
    ['体験→入塾成約率（%）', kpi.value.conversion_rate],
    ['退塾率（%）', kpi.value.churn_rate],
  ]
  const csv = rows.map(r => r.join(',')).join('\n')
  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = 'dashboard_kpi.csv'
  a.click()
}

onMounted(loadData)
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;

.dashboard { display: flex; flex-direction: column; gap: 20px; }

.filter-bar__inner {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.mb-6 { margin-bottom: 0; }

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
}

.kpi-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 24px 16px;
  text-align: center;

  &__label {
    font-size: 13px;
    color: $color-text-secondary;
    margin-bottom: 8px;
  }

  &__value {
    font-size: 36px;
    font-weight: 700;
    color: $color-text-primary;
    line-height: 1;
  }

  &__sub {
    font-size: 12px;
    color: $color-text-secondary;
    margin-top: 4px;
  }
}

.charts-row {
  display: grid;
  grid-template-columns: 1fr 320px;
  gap: 16px;
}

.chart-card { padding: 20px; }
.chart-title { font-size: 15px; font-weight: 600; margin-bottom: 16px; }

.chart-loading {
  height: 200px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.risk-legend {
  display: flex;
  justify-content: center;
  gap: 20px;
  margin-top: 16px;

  &__item {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 600;
  }
}

.alerts-panel { padding: 20px; }

.alert-list { display: flex; flex-direction: column; gap: 10px; margin-top: 12px; }

.alert-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  border-radius: $border-radius-btn;
  font-size: $font-size-sm;

  &--danger { background: rgba($color-danger, 0.07); border-left: 3px solid $color-danger; }
  &--warning { background: rgba($color-warning, 0.07); border-left: 3px solid $color-warning; }

  span:nth-child(2) { flex: 1; }
}
</style>