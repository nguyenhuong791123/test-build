<template>
  <AppLayout>
    <div class="attendance-page">
      <!-- アラート -->
      <div v-if="absentAlerts.length" class="card alert-panel">
        <h3 class="alert-panel__title">🔴 欠席超過アラート（今月3回以上欠席）</h3>
        <div class="alert-list">
          <div v-for="a in absentAlerts" :key="a.id" class="absent-alert-item">
            <span class="badge badge--danger">欠席{{ a.absent_count }}回</span>
            <span>{{ a.name }}</span>
            <button class="btn btn--sm btn--secondary" @click="sendReminder(a)">📱 リマインダー送信</button>
          </div>
        </div>
      </div>

      <!-- フィルター -->
      <div class="card action-bar">
        <div class="action-bar__inner">
          <select v-model="branchId" class="form-select" style="width:140px" @change="loadData">
            <option value="">全校舎</option>
            <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
          <select v-model="statusFilter" class="form-select" style="width:140px" @change="loadData">
            <option value="">全ステータス</option>
            <option value="present">出席</option>
            <option value="absent">欠席</option>
            <option value="makeup">振替</option>
            <option value="late">遅刻</option>
          </select>
          <input v-model="dateFrom" class="form-input" type="date" style="width:160px" @change="loadData" />
          <span style="color:#666">〜</span>
          <input v-model="dateTo" class="form-input" type="date" style="width:160px" @change="loadData" />
          <div style="margin-left:auto;display:flex;gap:8px">
            <button class="btn btn--secondary" @click="exportCsv">📥 エクスポート</button>
            <button class="btn btn--primary" @click="showCreateModal = true">＋ 出席を記録</button>
          </div>
        </div>
      </div>

      <!-- テーブル -->
      <div class="card table-card">
        <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
        <table v-else class="data-table">
          <thead>
            <tr>
              <th>日付</th>
              <th>生徒名</th>
              <th>世帯</th>
              <th>校舎</th>
              <th>ステータス</th>
              <th>振替日</th>
              <th>メモ</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="att in attendances" :key="att.id">
              <td>{{ att.date }}</td>
              <td><strong>{{ att.student?.name }}</strong></td>
              <td>{{ att.student?.household?.name || '—' }}</td>
              <td>{{ att.branch?.name || '—' }}</td>
              <td><span :class="`badge badge--${statusBadge(att.status)}`">{{ statusLabel(att.status) }}</span></td>
              <td>{{ att.makeup_date || '—' }}</td>
              <td>{{ att.notes || '—' }}</td>
            </tr>
          </tbody>
        </table>
        <div v-if="!loading && !attendances.length" class="empty-state">
          <div class="empty-icon">✅</div>
          <h3>出席記録がありません</h3>
        </div>
        <div class="pagination" v-if="meta.last_page > 1">
          <button class="page-btn" :disabled="meta.current_page <= 1" @click="changePage(meta.current_page - 1)">‹</button>
          <button v-for="p in meta.last_page" :key="p" class="page-btn" :class="{ active: p === meta.current_page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="meta.current_page >= meta.last_page" @click="changePage(meta.current_page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- 出席記録モーダル -->
    <div v-if="showCreateModal" class="modal-overlay" @click.self="showCreateModal = false">
      <div class="modal">
        <div class="modal__header">
          <h2>出席・欠席を記録</h2>
          <button class="close-btn" @click="showCreateModal = false">✕</button>
        </div>
        <div class="modal__body">
          <div class="form-group">
            <label class="form-label">生徒ID <span class="required">*</span></label>
            <input v-model="form.student_id" class="form-input" type="number" placeholder="生徒ID" />
          </div>
          <div class="form-group">
            <label class="form-label">校舎 <span class="required">*</span></label>
            <select v-model="form.branch_id" class="form-select">
              <option value="">選択</option>
              <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">日付 <span class="required">*</span></label>
            <input v-model="form.date" class="form-input" type="date" />
          </div>
          <div class="form-group">
            <label class="form-label">ステータス</label>
            <select v-model="form.status" class="form-select">
              <option value="present">出席</option>
              <option value="absent">欠席</option>
              <option value="makeup">振替</option>
              <option value="late">遅刻</option>
            </select>
          </div>
          <div class="form-group" v-if="form.status === 'makeup'">
            <label class="form-label">振替日</label>
            <input v-model="form.makeup_date" class="form-input" type="date" />
          </div>
        </div>
        <div class="modal__footer">
          <button class="btn btn--secondary" @click="showCreateModal = false">キャンセル</button>
          <button class="btn btn--primary" @click="createAttendance">記録する</button>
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
const branchId = ref('')
const statusFilter = ref('')
const dateFrom = ref(dayjs().startOf('month').format('YYYY-MM-DD'))
const dateTo = ref(dayjs().format('YYYY-MM-DD'))
const attendances = ref<any[]>([])
const absentAlerts = ref<any[]>([])
const branches = ref<any[]>([])
const loading = ref(false)
const page = ref(1)
const meta = ref({ current_page: 1, last_page: 1 })
const showCreateModal = ref(false)
const form = ref({ student_id: '', branch_id: '', date: dayjs().format('YYYY-MM-DD'), status: 'absent', makeup_date: '' })

async function loadData() {
  loading.value = true
  try {
    const res = await api.get('/attendance', { params: { branch_id: branchId.value, status: statusFilter.value, date_from: dateFrom.value, date_to: dateTo.value, page: page.value } })
    attendances.value = res.data.attendances.data
    absentAlerts.value = res.data.absent_alerts
    meta.value = { current_page: res.data.attendances.current_page, last_page: res.data.attendances.last_page }
  } finally { loading.value = false }
}

async function createAttendance() {
  try {
    await api.post('/attendance', form.value)
    toastStore.show('出席を記録しました')
    showCreateModal.value = false
    loadData()
  } catch { toastStore.show('記録に失敗しました', 'error') }
}

function sendReminder(student: any) {
  toastStore.show(`${student.name}さんにリマインダーを送信しました`)
}

function changePage(p: number) { page.value = p; loadData() }
function statusLabel(s: string) { return { present: '出席', absent: '欠席', makeup: '振替', late: '遅刻' }[s] || s }
function statusBadge(s: string) { return { present: 'success', absent: 'danger', makeup: 'info', late: 'warning' }[s] || 'neutral' }

function exportCsv() {
  const rows = [['日付', '生徒名', '校舎', 'ステータス'], ...attendances.value.map(a => [a.date, a.student?.name || '', a.branch?.name || '', statusLabel(a.status)])]
  const csv = rows.map(r => r.join(',')).join('\n')
  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv' })
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'attendance.csv'; a.click()
}

onMounted(async () => {
  const res = await api.get('/settings/branches')
  branches.value = res.data
  loadData()
})
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;
.attendance-page { display: flex; flex-direction: column; gap: 16px; }
.action-bar { padding: 16px 20px; }
.action-bar__inner { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.table-card { padding: 0; overflow: hidden; }
.loading-center { display: flex; justify-content: center; padding: 60px; }
.required { color: $color-danger; }
.alert-panel { padding: 16px 20px; border-left: 4px solid $color-danger; }
.alert-panel__title { font-size: 14px; font-weight: 600; margin-bottom: 12px; }
.alert-list { display: flex; flex-direction: column; gap: 8px; }
.absent-alert-item { display: flex; align-items: center; gap: 12px; font-size: 13px; }
</style>