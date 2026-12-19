<template>
  <AppLayout>
    <div class="trials-page">
      <div class="card action-bar">
        <div class="action-bar__inner">
          <input v-model="search" class="form-input" placeholder="生徒名・保護者名で検索" style="max-width:260px" @input="debouncedLoad" />
          <select v-model="statusFilter" class="form-select" style="width:140px" @change="loadData">
            <option value="">全ステータス</option>
            <option value="scheduled">予定</option>
            <option value="completed">完了</option>
            <option value="cancelled">キャンセル</option>
            <option value="no_show">無断欠席</option>
          </select>
          <div style="margin-left:auto;display:flex;gap:8px">
            <button class="btn btn--secondary" @click="exportCsv">📥 エクスポート</button>
            <button class="btn btn--primary" @click="showCreateModal = true">＋ 体験予約を登録</button>
          </div>
        </div>
      </div>

      <div class="card table-card">
        <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
        <table v-else class="data-table">
          <thead>
            <tr>
              <th>生徒名</th>
              <th>保護者名</th>
              <th>校舎</th>
              <th>体験日時</th>
              <th>ステータス</th>
              <th>フォローワークフロー</th>
              <th>操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="trial in trials" :key="trial.id">
              <td><strong>{{ trial.student_name }}</strong></td>
              <td>{{ trial.lead?.name || '—' }}</td>
              <td>{{ trial.branch?.name || '—' }}</td>
              <td>{{ formatDate(trial.trial_date) }}</td>
              <td><span :class="`badge badge--${statusBadge(trial.status)}`">{{ statusLabel(trial.status) }}</span></td>
              <td>
                <div class="follow-steps">
                  <div class="follow-step" :class="{ done: trial.day0_sent }">
                    <span>Day0</span>
                    <span v-if="trial.day0_sent">✅</span><span v-else>⬜</span>
                  </div>
                  <div class="follow-step" :class="{ done: trial.day2_sent }">
                    <span>Day2</span>
                    <span v-if="trial.day2_sent">✅</span><span v-else>⬜</span>
                  </div>
                  <div class="follow-step" :class="{ done: trial.day5_sent }">
                    <span>Day5</span>
                    <span v-if="trial.day5_sent">✅</span><span v-else>⬜</span>
                  </div>
                </div>
              </td>
              <td>
                <div style="display:flex;gap:6px">
                  <button
                    v-if="!trial.day0_sent" class="btn btn--sm btn--primary"
                    @click="sendFollowUp(trial.id, 'day0')"
                  >Day0送信</button>
                  <button
                    v-else-if="!trial.day2_sent" class="btn btn--sm btn--secondary"
                    @click="sendFollowUp(trial.id, 'day2')"
                  >Day2送信</button>
                  <button
                    v-else-if="!trial.day5_sent" class="btn btn--sm btn--secondary"
                    @click="sendFollowUp(trial.id, 'day5')"
                  >Day5送信</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <div v-if="!loading && !trials.length" class="empty-state">
          <div class="empty-icon">📅</div>
          <h3>体験予約がありません</h3>
        </div>
        <div class="pagination" v-if="meta.last_page > 1">
          <button class="page-btn" :disabled="meta.current_page <= 1" @click="changePage(meta.current_page - 1)">‹</button>
          <button v-for="p in meta.last_page" :key="p" class="page-btn" :class="{ active: p === meta.current_page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="meta.current_page >= meta.last_page" @click="changePage(meta.current_page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- 体験予約登録モーダル -->
    <div v-if="showCreateModal" class="modal-overlay" @click.self="showCreateModal = false">
      <div class="modal">
        <div class="modal__header">
          <h2>体験予約を登録</h2>
          <button class="close-btn" @click="showCreateModal = false">✕</button>
        </div>
        <div class="modal__body">
          <div class="form-group">
            <label class="form-label">生徒名 <span class="required">*</span></label>
            <input v-model="form.student_name" class="form-input" placeholder="山田 太郎" />
          </div>
          <div class="form-group">
            <label class="form-label">体験日時 <span class="required">*</span></label>
            <input v-model="form.trial_date" class="form-input" type="datetime-local" />
          </div>
          <div class="form-group">
            <label class="form-label">校舎 <span class="required">*</span></label>
            <select v-model="form.branch_id" class="form-select">
              <option value="">選択してください</option>
              <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">紐付けるリードID</label>
            <input v-model="form.lead_id" class="form-input" type="number" placeholder="リードID" />
          </div>
        </div>
        <div class="modal__footer">
          <button class="btn btn--secondary" @click="showCreateModal = false">キャンセル</button>
          <button class="btn btn--primary" @click="createTrial">登録する</button>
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
const search = ref('')
const statusFilter = ref('')
const trials = ref<any[]>([])
const branches = ref<any[]>([])
const loading = ref(false)
const page = ref(1)
const meta = ref({ current_page: 1, last_page: 1 })
const showCreateModal = ref(false)
const form = ref({ student_name: '', trial_date: '', branch_id: '', lead_id: 1 })

let debounceTimer: ReturnType<typeof setTimeout>
function debouncedLoad() { clearTimeout(debounceTimer); debounceTimer = setTimeout(() => { page.value = 1; loadData() }, 400) }

async function loadData() {
  loading.value = true
  try {
    const res = await api.get('/trials', { params: { search: search.value, status: statusFilter.value, page: page.value } })
    trials.value = res.data.data
    meta.value = { current_page: res.data.current_page, last_page: res.data.last_page }
  } finally { loading.value = false }
}

async function createTrial() {
  if (!form.value.student_name || !form.value.trial_date || !form.value.branch_id) {
    toastStore.show('必須項目を入力してください', 'error'); return
  }
  try {
    await api.post('/trials', form.value)
    toastStore.show('体験予約を登録しました')
    showCreateModal.value = false
    loadData()
  } catch { toastStore.show('登録に失敗しました', 'error') }
}

async function sendFollowUp(id: number, day: string) {
  try {
    await api.post(`/trials/${id}/follow-up`, { day })
    toastStore.show(`${day.toUpperCase()}フォローメッセージを送信しました`)
    loadData()
  } catch { toastStore.show('送信に失敗しました', 'error') }
}

function changePage(p: number) { page.value = p; loadData() }
function formatDate(d: string) { return dayjs(d).format('YYYY/MM/DD HH:mm') }
function statusLabel(s: string) { return { scheduled: '予定', completed: '完了', cancelled: 'キャンセル', no_show: '無断欠席' }[s] || s }
function statusBadge(s: string) { return { scheduled: 'info', completed: 'success', cancelled: 'neutral', no_show: 'danger' }[s] || 'neutral' }

function exportCsv() {
  const rows = [['生徒名', '保護者', '校舎', '体験日時', 'ステータス'], ...trials.value.map(t => [t.student_name, t.lead?.name || '', t.branch?.name || '', formatDate(t.trial_date), statusLabel(t.status)])]
  const csv = rows.map(r => r.join(',')).join('\n')
  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv' })
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'trials.csv'; a.click()
}

onMounted(async () => {
  const res = await api.get('/settings/branches')
  branches.value = res.data
  loadData()
})
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;
.trials-page { display: flex; flex-direction: column; gap: 16px; }
.action-bar { padding: 16px 20px; }
.action-bar__inner { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.table-card { padding: 0; overflow: hidden; }
.loading-center { display: flex; justify-content: center; padding: 60px; }
.required { color: $color-danger; }
.follow-steps { display: flex; gap: 10px; }
.follow-step { display: flex; flex-direction: column; align-items: center; font-size: 11px; color: $color-text-secondary; gap: 2px; &.done { color: $color-primary; } }
</style>