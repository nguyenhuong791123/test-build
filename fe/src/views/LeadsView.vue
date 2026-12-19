<template>
  <AppLayout>
    <div class="leads-page">
      <!-- 操作バー -->
      <div class="card action-bar">
        <div class="action-bar__inner">
          <input v-model="search" class="form-input" placeholder="氏名・電話番号・メールで検索" style="max-width:280px" @input="debouncedLoad" />
          <select v-model="branchId" class="form-select" style="width:140px" @change="loadData">
            <option value="">全校舎</option>
            <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
          <div style="margin-left:auto;display:flex;gap:8px">
            <button class="btn btn--secondary" @click="exportCsv">📥 CSVエクスポート</button>
            <button class="btn btn--primary" @click="showCreateModal = true">＋ 新規リードを登録</button>
          </div>
        </div>
      </div>

      <!-- カンバンボード -->
      <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
      <div v-else class="kanban-board">
        <div v-for="(col, stage) in kanban" :key="stage" class="kanban-col">
          <div class="kanban-col__header">
            <span class="kanban-col__title">{{ col.label }}</span>
            <span class="kanban-col__count">{{ col.leads.length }}</span>
          </div>
          <div class="kanban-col__body">
            <div
              v-for="lead in col.leads"
              :key="lead.id"
              class="kanban-card"
              @click="openEditModal(lead)"
            >
              <div class="kanban-card__name">{{ lead.name }}</div>
              <div class="kanban-card__source">
                <span class="badge badge--info">{{ lead.source || '—' }}</span>
              </div>
              <div class="kanban-card__meta">
                <span>{{ lead.branch?.name || '—' }}</span>
              </div>
              <div class="kanban-card__date">{{ formatDate(lead.created_at) }}</div>
            </div>
            <div v-if="!col.leads.length" class="kanban-empty">リードなし</div>
          </div>
        </div>
      </div>
    </div>

    <!-- リード登録モーダル -->
    <div v-if="showCreateModal" class="modal-overlay" @click.self="showCreateModal = false">
      <div class="modal">
        <div class="modal__header">
          <h2>新規リードを登録</h2>
          <button class="close-btn" @click="showCreateModal = false">✕</button>
        </div>
        <div class="modal__body">
          <div v-if="duplicateWarning" class="warning-alert">⚠️ {{ duplicateWarning }}</div>
          <div class="form-group">
            <label class="form-label">氏名 <span class="required">*</span></label>
            <input v-model="form.name" class="form-input" placeholder="山田 花子" />
          </div>
          <div class="form-group">
            <label class="form-label">電話番号</label>
            <input v-model="form.phone" class="form-input" placeholder="090-0000-0000" />
          </div>
          <div class="form-group">
            <label class="form-label">メールアドレス</label>
            <input v-model="form.email" class="form-input" type="email" />
          </div>
          <div class="form-group">
            <label class="form-label">流入元</label>
            <select v-model="form.source" class="form-select">
              <option value="Web問い合わせ">Web問い合わせ</option>
              <option value="LINE">LINE</option>
              <option value="紹介">紹介</option>
              <option value="電話">電話</option>
              <option value="チラシ">チラシ</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">担当校舎 <span class="required">*</span></label>
            <select v-model="form.branch_id" class="form-select">
              <option value="">選択</option>
              <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
          </div>
        </div>
        <div class="modal__footer">
          <button class="btn btn--secondary" @click="showCreateModal = false">キャンセル</button>
          <button class="btn btn--primary" @click="createLead" :disabled="createLoading">登録する</button>
        </div>
      </div>
    </div>

    <!-- リード編集モーダル -->
    <div v-if="showEditModal && editLead" class="modal-overlay" @click.self="showEditModal = false">
      <div class="modal">
        <div class="modal__header">
          <h2>{{ editLead.name }}</h2>
          <button class="close-btn" @click="showEditModal = false">✕</button>
        </div>
        <div class="modal__body">
          <div class="form-group">
            <label class="form-label">ステージ</label>
            <select v-model="editLead.stage" class="form-select">
              <option v-for="(label, key) in stageLabels" :key="key" :value="key">{{ label }}</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">メモ</label>
            <textarea v-model="editLead.notes" class="form-textarea"></textarea>
          </div>
        </div>
        <div class="modal__footer">
          <button class="btn btn--secondary" style="color:#B53A2F;border-color:#B53A2F" @click="deleteLead">削除</button>
          <button class="btn btn--secondary" @click="showEditModal = false">キャンセル</button>
          <button class="btn btn--primary" @click="updateLead">保存する</button>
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
const branchId = ref('')
const kanban = ref<any>({})
const branches = ref<any[]>([])
const loading = ref(false)
const showCreateModal = ref(false)
const showEditModal = ref(false)
const editLead = ref<any>(null)
const createLoading = ref(false)
const duplicateWarning = ref('')
const form = ref({ name: '', phone: '', email: '', source: 'Web問い合わせ', branch_id: '' })

const stageLabels: Record<string, string> = {
  new: '新規', contacted: '接触済み', trial_scheduled: '体験予定',
  trial_done: '体験済み', negotiating: '商談中', won: '成約', lost: '失注',
}

let debounceTimer: ReturnType<typeof setTimeout>
function debouncedLoad() { clearTimeout(debounceTimer); debounceTimer = setTimeout(loadData, 400) }

async function loadData() {
  loading.value = true
  try {
    const res = await api.get('/leads', { params: { search: search.value, branch_id: branchId.value } })
    kanban.value = res.data.kanban
  } finally { loading.value = false }
}

async function loadBranches() {
  const res = await api.get('/settings/branches')
  branches.value = res.data
}

async function createLead() {
  if (!form.value.name || !form.value.branch_id) { toastStore.show('必須項目を入力してください', 'error'); return }
  createLoading.value = true
  duplicateWarning.value = ''
  try {
    const res = await api.post('/leads', form.value)
    if (res.data.duplicate_warning) duplicateWarning.value = res.data.duplicate_warning
    else {
      toastStore.show('リードを登録しました')
      showCreateModal.value = false
      form.value = { name: '', phone: '', email: '', source: 'Web問い合わせ', branch_id: '' }
      loadData()
    }
  } catch { toastStore.show('登録に失敗しました', 'error') }
  finally { createLoading.value = false }
}

function openEditModal(lead: any) { editLead.value = { ...lead }; showEditModal.value = true }

async function updateLead() {
  try {
    await api.put(`/leads/${editLead.value.id}`, editLead.value)
    toastStore.show('更新しました')
    showEditModal.value = false
    loadData()
  } catch { toastStore.show('更新に失敗しました', 'error') }
}

async function deleteLead() {
  if (!confirm('このリードを削除しますか？')) return
  try {
    await api.delete(`/leads/${editLead.value.id}`)
    toastStore.show('削除しました')
    showEditModal.value = false
    loadData()
  } catch { toastStore.show('削除に失敗しました', 'error') }
}

function formatDate(d: string) { return dayjs(d).format('M/D') }

function exportCsv() {
  const rows: string[][] = [['氏名', 'ステージ', '流入元', '校舎', '登録日']]
  Object.values(kanban.value).forEach((col: any) => {
    col.leads.forEach((l: any) => rows.push([l.name, stageLabels[l.stage] || l.stage, l.source || '', l.branch?.name || '', l.created_at?.substring(0, 10) || '']))
  })
  const csv = rows.map(r => r.join(',')).join('\n')
  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv' })
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'leads.csv'; a.click()
}

onMounted(() => { loadBranches(); loadData() })
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;

.leads-page { display: flex; flex-direction: column; gap: 16px; }
.action-bar { padding: 16px 20px; }
.action-bar__inner { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.loading-center { display: flex; justify-content: center; padding: 60px; }

.kanban-board {
  display: flex;
  gap: 12px;
  overflow-x: auto;
  padding-bottom: 8px;
  align-items: flex-start;
}

.kanban-col {
  min-width: 200px;
  flex: 1;
  background: $color-background;
  border-radius: $border-radius-card;
  border: 1px solid $color-border;
  overflow: hidden;

  &__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: $color-surface;
    border-bottom: 1px solid $color-border;
  }

  &__title { font-size: 13px; font-weight: 600; color: $color-text-primary; }

  &__count {
    background: $color-primary;
    color: white;
    border-radius: 10px;
    padding: 1px 8px;
    font-size: 12px;
    font-weight: 600;
  }

  &__body { padding: 10px; display: flex; flex-direction: column; gap: 8px; min-height: 200px; }
}

.kanban-card {
  background: $color-surface;
  border-radius: $border-radius-btn;
  padding: 12px;
  box-shadow: $shadow-card;
  cursor: pointer;
  transition: box-shadow 0.2s;
  border: 1px solid $color-border;

  &:hover { box-shadow: $shadow-card-hover; }

  &__name { font-size: 13px; font-weight: 600; margin-bottom: 6px; }
  &__source { margin-bottom: 4px; }
  &__meta { font-size: 12px; color: $color-text-secondary; margin-bottom: 2px; }
  &__date { font-size: 11px; color: $color-text-secondary; }
}

.kanban-empty { text-align: center; color: $color-text-secondary; font-size: 12px; padding: 20px 0; }

.required { color: $color-danger; }

.warning-alert {
  background: rgba($color-warning, 0.1);
  border: 1px solid rgba($color-warning, 0.3);
  border-radius: $border-radius-btn;
  color: $color-warning;
  padding: 10px 14px;
  font-size: $font-size-sm;
  margin-bottom: 16px;
}
</style>