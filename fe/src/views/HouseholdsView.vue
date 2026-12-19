<template>
  <AppLayout>
    <div class="households-page">
      <!-- 検索・フィルター -->
      <div class="card search-bar">
        <div class="search-bar__inner">
          <input
            v-model="search"
            class="form-input"
            placeholder="世帯名・保護者名・電話番号で検索"
            style="max-width:320px"
            @input="debouncedLoad"
          />
          <select v-model="branchId" class="form-select" style="width:160px" @change="loadData">
            <option value="">全校舎</option>
            <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
          <div style="margin-left:auto;display:flex;gap:8px">
            <button class="btn btn--secondary" @click="exportCsv">📥 エクスポート</button>
            <button class="btn btn--primary" @click="showCreateModal = true">＋ 世帯を新規作成</button>
          </div>
        </div>
      </div>

      <!-- テーブル -->
      <div class="card table-card">
        <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
        <table v-else class="data-table">
          <thead>
            <tr>
              <th>世帯名</th>
              <th>保護者</th>
              <th>在籍ブランド</th>
              <th>校舎</th>
              <th>生徒数</th>
              <th>電話番号</th>
              <th>退塾リスク</th>
              <th>操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="hh in households" :key="hh.id">
              <td>
                <router-link :to="`/households/${hh.id}`" class="household-link">
                  {{ hh.name }}
                </router-link>
              </td>
              <td>{{ hh.parents?.[0]?.name || '—' }}</td>
              <td>
                <span class="badge badge--info">{{ hh.branch?.brand || '—' }}</span>
              </td>
              <td>{{ hh.branch?.name || '—' }}</td>
              <td>{{ hh.students?.length ?? 0 }}名</td>
              <td>{{ hh.phone || '—' }}</td>
              <td>
                <span v-if="hh.churn_prediction" :class="`badge badge--${hh.churn_prediction.risk_level}`">
                  {{ riskLabel(hh.churn_prediction.risk_level) }}
                </span>
                <span v-else class="badge badge--neutral">なし</span>
              </td>
              <td>
                <router-link :to="`/households/${hh.id}`" class="btn btn--sm btn--secondary">詳細</router-link>
              </td>
            </tr>
          </tbody>
        </table>
        <div v-if="!loading && !households.length" class="empty-state">
          <div class="empty-icon">🏠</div>
          <h3>世帯が見つかりません</h3>
          <p>検索条件を変更するか、新しい世帯を作成してください</p>
        </div>

        <!-- ページネーション -->
        <div class="pagination" v-if="meta.last_page > 1">
          <button class="page-btn" :disabled="meta.current_page <= 1" @click="changePage(meta.current_page - 1)">‹</button>
          <button
            v-for="p in meta.last_page"
            :key="p"
            class="page-btn"
            :class="{ active: p === meta.current_page }"
            @click="changePage(p)"
          >{{ p }}</button>
          <button class="page-btn" :disabled="meta.current_page >= meta.last_page" @click="changePage(meta.current_page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- 世帯作成モーダル -->
    <div v-if="showCreateModal" class="modal-overlay" @click.self="showCreateModal = false">
      <div class="modal">
        <div class="modal__header">
          <h2>世帯を新規作成</h2>
          <button class="close-btn" @click="showCreateModal = false">✕</button>
        </div>
        <div class="modal__body">
          <div class="form-group">
            <label class="form-label">世帯名 <span class="required">*</span></label>
            <input v-model="form.name" class="form-input" placeholder="例：山田家" />
          </div>
          <div class="form-group">
            <label class="form-label">電話番号</label>
            <input v-model="form.phone" class="form-input" placeholder="090-0000-0000" />
          </div>
          <div class="form-group">
            <label class="form-label">メールアドレス</label>
            <input v-model="form.email" class="form-input" type="email" placeholder="example@email.com" />
          </div>
          <div class="form-group">
            <label class="form-label">校舎 <span class="required">*</span></label>
            <select v-model="form.branch_id" class="form-select">
              <option value="">選択してください</option>
              <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
          </div>
        </div>
        <div class="modal__footer">
          <button class="btn btn--secondary" @click="showCreateModal = false">キャンセル</button>
          <button class="btn btn--primary" @click="createHousehold" :disabled="createLoading">
            {{ createLoading ? '作成中...' : '作成する' }}
          </button>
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

const toastStore = useToastStore()
const search = ref('')
const branchId = ref('')
const households = ref<any[]>([])
const branches = ref<any[]>([])
const loading = ref(false)
const page = ref(1)
const meta = ref({ current_page: 1, last_page: 1 })
const showCreateModal = ref(false)
const createLoading = ref(false)
const form = ref({ name: '', phone: '', email: '', branch_id: '' })

let debounceTimer: ReturnType<typeof setTimeout>
function debouncedLoad() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => { page.value = 1; loadData() }, 400)
}

async function loadData() {
  loading.value = true
  try {
    const res = await api.get('/households', {
      params: { search: search.value, branch_id: branchId.value, page: page.value }
    })
    households.value = res.data.data
    meta.value = { current_page: res.data.current_page, last_page: res.data.last_page }
  } finally {
    loading.value = false
  }
}

async function loadBranches() {
  const res = await api.get('/settings/branches')
  branches.value = res.data
}

async function createHousehold() {
  if (!form.value.name || !form.value.branch_id) {
    toastStore.show('世帯名と校舎は必須です', 'error'); return
  }
  createLoading.value = true
  try {
    await api.post('/households', form.value)
    toastStore.show('世帯を作成しました')
    showCreateModal.value = false
    form.value = { name: '', phone: '', email: '', branch_id: '' }
    loadData()
  } catch {
    toastStore.show('作成に失敗しました', 'error')
  } finally {
    createLoading.value = false
  }
}

function changePage(p: number) { page.value = p; loadData() }

function riskLabel(level: string) {
  return { high: '高リスク', medium: '中リスク', low: '低リスク' }[level] || level
}

function exportCsv() {
  const rows = [['世帯名', '保護者', '校舎', '電話番号'], ...households.value.map(h => [h.name, h.parents?.[0]?.name || '', h.branch?.name || '', h.phone || ''])]
  const csv = rows.map(r => r.join(',')).join('\n')
  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a'); a.href = url; a.download = 'households.csv'; a.click()
}

onMounted(() => { loadBranches(); loadData() })
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;

.households-page { display: flex; flex-direction: column; gap: 16px; }

.search-bar { padding: 16px 20px; }
.search-bar__inner { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }

.table-card { padding: 0; overflow: hidden; }
.loading-center { display: flex; justify-content: center; padding: 60px; }

.household-link {
  color: $color-primary;
  font-weight: 600;
  &:hover { text-decoration: underline; }
}

.required { color: $color-danger; }
</style>