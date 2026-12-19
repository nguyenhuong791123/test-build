<template>
  <AppLayout>
    <div class="churn-page">
      <!-- サマリー -->
      <div class="risk-summary">
        <div class="risk-card risk-card--high">
          <div class="risk-card__label">高リスク</div>
          <div class="risk-card__value">{{ summary.high }}</div>
          <div class="risk-card__sub">名</div>
        </div>
        <div class="risk-card risk-card--medium">
          <div class="risk-card__label">中リスク</div>
          <div class="risk-card__value">{{ summary.medium }}</div>
          <div class="risk-card__sub">名</div>
        </div>
        <div class="risk-card risk-card--low">
          <div class="risk-card__label">低リスク</div>
          <div class="risk-card__value">{{ summary.low }}</div>
          <div class="risk-card__sub">名</div>
        </div>
      </div>

      <!-- フィルター・操作 -->
      <div class="card action-bar">
        <div class="action-bar__inner">
          <select v-model="riskFilter" class="form-select" style="width:140px" @change="loadData">
            <option value="">全リスク</option>
            <option value="high">高リスク</option>
            <option value="medium">中リスク</option>
            <option value="low">低リスク</option>
          </select>
          <select v-model="branchId" class="form-select" style="width:140px" @change="loadData">
            <option value="">全校舎</option>
            <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
          <div style="margin-left:auto;display:flex;gap:8px">
            <button
              v-if="selectedIds.length"
              class="btn btn--primary"
              @click="showBulkTaskModal = true"
            >📋 選択した{{ selectedIds.length }}名にタスクを作成</button>
            <button class="btn btn--secondary" @click="exportCsv">📥 エクスポート</button>
          </div>
        </div>
      </div>

      <!-- リスト -->
      <div class="card table-card">
        <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
        <table v-else class="data-table">
          <thead>
            <tr>
              <th><input type="checkbox" @change="toggleAll($event)" /></th>
              <th>生徒名</th>
              <th>世帯</th>
              <th>校舎</th>
              <th>リスクスコア</th>
              <th>リスクレベル</th>
              <th>主要因</th>
              <th>操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="pred in predictions" :key="pred.id">
              <td><input type="checkbox" :value="pred.student_id" v-model="selectedIds" /></td>
              <td><strong>{{ pred.student?.name }}</strong></td>
              <td>{{ pred.student?.household?.name || '—' }}</td>
              <td>{{ pred.student?.branch?.name || '—' }}</td>
              <td>
                <div class="risk-bar">
                  <div class="risk-bar__fill" :class="`risk-bar__fill--${pred.risk_level}`" :style="`width:${pred.risk_score * 100}%`"></div>
                </div>
                <span class="risk-pct">{{ Math.round(pred.risk_score * 100) }}%</span>
              </td>
              <td><span :class="`badge badge--${pred.risk_level}`">{{ riskLabel(pred.risk_level) }}</span></td>
              <td>
                <span v-if="pred.shap_values?.[0]" class="shap-top">
                  {{ pred.shap_values[0].feature }}
                </span>
              </td>
              <td>
                <button class="btn btn--sm btn--secondary" @click="openDetail(pred)">NBA詳細</button>
              </td>
            </tr>
          </tbody>
        </table>
        <div v-if="!loading && !predictions.length" class="empty-state">
          <div class="empty-icon">⚠️</div>
          <h3>該当する生徒がいません</h3>
        </div>
        <div class="pagination" v-if="meta.last_page > 1">
          <button class="page-btn" :disabled="meta.current_page <= 1" @click="changePage(meta.current_page - 1)">‹</button>
          <button v-for="p in meta.last_page" :key="p" class="page-btn" :class="{ active: p === meta.current_page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="meta.current_page >= meta.last_page" @click="changePage(meta.current_page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- NBA詳細モーダル -->
    <div v-if="showDetailModal && selectedPred" class="modal-overlay" @click.self="showDetailModal = false">
      <div class="modal" style="max-width:600px">
        <div class="modal__header">
          <h2>{{ selectedPred.student?.name }} さんの退塾リスク詳細</h2>
          <button class="close-btn" @click="showDetailModal = false">✕</button>
        </div>
        <div class="modal__body">
          <div class="detail-risk">
            <span class="risk-pct-large" :class="`risk-${selectedPred.risk_level}`">{{ Math.round(selectedPred.risk_score * 100) }}%</span>
            <span :class="`badge badge--${selectedPred.risk_level}`" style="font-size:14px;padding:4px 12px">{{ riskLabel(selectedPred.risk_level) }}</span>
          </div>

          <h3 style="margin:16px 0 10px;font-size:14px;font-weight:600">📊 リスク要因の重要度（SHAP）</h3>
          <div class="shap-chart">
            <div v-for="sv in selectedPred.shap_values" :key="sv.feature" class="shap-row">
              <span class="shap-feature">{{ sv.feature }}</span>
              <div class="shap-track">
                <div class="shap-fill" :class="sv.value > 0 ? 'shap-fill--pos' : 'shap-fill--neg'" :style="`width:${Math.min(Math.abs(sv.value) * 300, 180)}px`"></div>
              </div>
              <span class="shap-val" :class="sv.value > 0 ? 'text-danger' : 'text-primary'">{{ sv.value > 0 ? '+' : '' }}{{ sv.value.toFixed(2) }}</span>
            </div>
          </div>

          <h3 style="margin:16px 0 10px;font-size:14px;font-weight:600">🤖 次善アクション（NBA）提案</h3>
          <div class="nba-list">
            <div v-for="(action, i) in selectedPred.nba_actions" :key="i" class="nba-item">
              <span class="nba-num">{{ i + 1 }}</span>
              <span>{{ action }}</span>
            </div>
          </div>
        </div>
        <div class="modal__footer">
          <button class="btn btn--secondary" @click="showDetailModal = false">閉じる</button>
          <router-link :to="`/households/${selectedPred.household_id}`" class="btn btn--primary">世帯詳細を見る</router-link>
        </div>
      </div>
    </div>

    <!-- 一括タスク作成モーダル -->
    <div v-if="showBulkTaskModal" class="modal-overlay" @click.self="showBulkTaskModal = false">
      <div class="modal">
        <div class="modal__header">
          <h2>タスクを一括作成（{{ selectedIds.length }}名）</h2>
          <button class="close-btn" @click="showBulkTaskModal = false">✕</button>
        </div>
        <div class="modal__body">
          <div class="form-group">
            <label class="form-label">タスクタイトル</label>
            <input v-model="bulkTaskTitle" class="form-input" placeholder="退塾リスク対応：保護者フォローアップ" />
          </div>
          <div class="form-group">
            <label class="form-label">期限</label>
            <input v-model="bulkTaskDue" class="form-input" type="date" />
          </div>
        </div>
        <div class="modal__footer">
          <button class="btn btn--secondary" @click="showBulkTaskModal = false">キャンセル</button>
          <button class="btn btn--primary" @click="createBulkTasks">作成する</button>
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
const riskFilter = ref('')
const branchId = ref('')
const predictions = ref<any[]>([])
const summary = ref({ high: 0, medium: 0, low: 0 })
const branches = ref<any[]>([])
const loading = ref(false)
const page = ref(1)
const meta = ref({ current_page: 1, last_page: 1 })
const selectedIds = ref<number[]>([])
const selectedPred = ref<any>(null)
const showDetailModal = ref(false)
const showBulkTaskModal = ref(false)
const bulkTaskTitle = ref('退塾リスク対応：保護者フォローアップ')
const bulkTaskDue = ref(dayjs().add(3, 'day').format('YYYY-MM-DD'))

async function loadData() {
  loading.value = true
  selectedIds.value = []
  try {
    const res = await api.get('/churn', { params: { risk_level: riskFilter.value, branch_id: branchId.value, page: page.value } })
    predictions.value = res.data.predictions.data
    summary.value = res.data.summary
    meta.value = { current_page: res.data.predictions.current_page, last_page: res.data.predictions.last_page }
  } finally { loading.value = false }
}

function openDetail(pred: any) { selectedPred.value = pred; showDetailModal.value = true }

function toggleAll(e: Event) {
  const checked = (e.target as HTMLInputElement).checked
  selectedIds.value = checked ? predictions.value.map(p => p.student_id) : []
}

async function createBulkTasks() {
  try {
    const res = await api.post('/churn/bulk-tasks', {
      student_ids: selectedIds.value,
      task_title: bulkTaskTitle.value,
      due_date: bulkTaskDue.value,
    })
    toastStore.show(res.data.message)
    showBulkTaskModal.value = false
    selectedIds.value = []
  } catch { toastStore.show('タスク作成に失敗しました', 'error') }
}

function changePage(p: number) { page.value = p; loadData() }
function riskLabel(l: string) { return { high: '高リスク', medium: '中リスク', low: '低リスク' }[l] || l }

function exportCsv() {
  const rows = [['生徒名', '世帯', '校舎', 'リスクスコア', 'リスクレベル'], ...predictions.value.map(p => [p.student?.name || '', p.student?.household?.name || '', p.student?.branch?.name || '', Math.round(p.risk_score * 100) + '%', riskLabel(p.risk_level)])]
  const csv = rows.map(r => r.join(',')).join('\n')
  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv' })
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'churn_risk.csv'; a.click()
}

onMounted(async () => {
  const res = await api.get('/settings/branches')
  branches.value = res.data
  loadData()
})
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;

.churn-page { display: flex; flex-direction: column; gap: 16px; }

.risk-summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }

.risk-card {
  border-radius: $border-radius-card;
  padding: 20px;
  text-align: center;
  border: 2px solid;

  &__label { font-size: 13px; font-weight: 600; margin-bottom: 6px; }
  &__value { font-size: 36px; font-weight: 700; }
  &__sub { font-size: 12px; margin-top: 2px; }

  &--high { border-color: $color-danger; background: rgba($color-danger, 0.07); .risk-card__label, .risk-card__value { color: $color-danger; } }
  &--medium { border-color: $color-warning; background: rgba($color-warning, 0.07); .risk-card__label, .risk-card__value { color: $color-warning; } }
  &--low { border-color: $color-primary; background: rgba($color-primary, 0.07); .risk-card__label, .risk-card__value { color: $color-primary; } }
}

.action-bar { padding: 16px 20px; }
.action-bar__inner { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.table-card { padding: 0; overflow: hidden; }
.loading-center { display: flex; justify-content: center; padding: 60px; }

.risk-bar { width: 100px; height: 8px; background: $color-background; border-radius: 4px; overflow: hidden; display: inline-block; vertical-align: middle; margin-right: 6px; }
.risk-bar__fill { height: 100%; border-radius: 4px; &--high { background: $color-danger; } &--medium { background: $color-warning; } &--low { background: $color-primary; } }
.risk-pct { font-size: 13px; fontFILE: fe/src/views/ChurnView.vue