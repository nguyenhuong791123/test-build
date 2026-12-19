<template>
  <div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="page-title">カンバン式リード管理</h1>
        <p class="text-text-secondary text-sm mt-1">パイプラインのステージ別にリードを管理します</p>
      </div>
      <div class="flex gap-3">
        <button @click="showCreateModal = true" class="btn-primary">＋ 新規リードを登録</button>
        <button @click="exportCSV" class="btn-secondary">📥 CSVエクスポート</button>
      </div>
    </div>

    <!-- 検索 -->
    <div class="card">
      <div class="flex gap-3 flex-wrap">
        <input v-model="search" type="text" class="form-input w-72" placeholder="氏名・電話番号・メールで検索" />
        <select v-model="filterBrand" class="form-select w-36">
          <option value="">全ブランド</option>
          <option>J PREP</option><option>Kids A+</option><option>Sunnyside</option>
        </select>
      </div>
    </div>

    <!-- カンバンボード -->
    <div class="overflow-x-auto pb-4">
      <div class="flex gap-4 min-w-max">
        <div v-for="stage in stages" :key="stage"
          class="w-64 bg-background rounded-card p-3 flex-shrink-0">
          <div class="flex items-center justify-between mb-3">
            <span class="text-sm font-semibold text-text-primary">{{ stage }}</span>
            <span class="badge-info">{{ filteredKanban[stage]?.length ?? 0 }}</span>
          </div>
          <div class="space-y-2 min-h-32">
            <div v-for="lead in filteredKanban[stage]" :key="lead.id"
              class="bg-surface rounded-btn p-3 shadow-subtle cursor-pointer hover:shadow-subtle-md transition-shadow">
              <div class="text-sm font-semibold text-text-primary mb-1">{{ lead.name }}</div>
              <div class="text-xs text-text-secondary">{{ lead.brand }} / {{ lead.school }}</div>
              <div class="text-xs text-text-secondary mt-1">{{ lead.phone }}</div>
              <div class="flex items-center justify-between mt-2">
                <span class="badge-info text-xs">{{ lead.source }}</span>
                <div class="flex gap-1">
                  <button v-for="nextStage in getNextStages(stage)" :key="nextStage"
                    @click="moveStage(lead.id, nextStage)"
                    class="text-xs text-primary hover:text-primary-dark">→</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 新規リード登録モーダル -->
    <div v-if="showCreateModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
      <div class="bg-surface rounded-card shadow-subtle-md w-full max-w-md p-6">
        <h2 class="section-title mb-5">新規リードを登録</h2>
        <div class="space-y-4">
          <div>
            <label class="form-label">氏名 <span class="text-danger">*</span></label>
            <input v-model="form.name" type="text" class="form-input" placeholder="例：山田 太郎" />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="form-label">電話番号</label>
              <input v-model="form.phone" type="tel" class="form-input" placeholder="090-xxxx-xxxx" />
            </div>
            <div>
              <label class="form-label">メールアドレス</label>
              <input v-model="form.email" type="email" class="form-input" placeholder="email@example.com" />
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
            <label class="form-label">流入元</label>
            <select v-model="form.source" class="form-select">
              <option>Web</option><option>LINE</option><option>電話</option><option>紹介</option><option>チラシ</option>
            </select>
          </div>
        </div>
        <div class="flex justify-end gap-3 mt-6">
          <button @click="showCreateModal = false" class="btn-ghost">キャンセル</button>
          <button @click="createLead" class="btn-primary">登録する</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/api/client'

const kanban = ref<Record<string, any[]>>({})
const stages = ref<string[]>([])
const search = ref('')
const filterBrand = ref('')
const showCreateModal = ref(false)
const form = ref({ name: '', email: '', phone: '', brand: 'J PREP', school: '', source: 'Web' })

const filteredKanban = computed(() => {
  const result: Record<string, any[]> = {}
  for (const stage of stages.value) {
    result[stage] = (kanban.value[stage] ?? []).filter(l => {
      const matchSearch = !search.value || l.name.includes(search.value) || l.phone?.includes(search.value) || l.email?.includes(search.value)
      const matchBrand = !filterBrand.value || l.brand === filterBrand.value
      return matchSearch && matchBrand
    })
  }
  return result
})

function getNextStages(current: string): string[] {
  const idx = stages.value.indexOf(current)
  return idx < stages.value.length - 2 ? [stages.value[idx + 1]] : []
}

async function moveStage(id: number, stage: string) {
  await api.patch(`/leads/${id}/stage`, { stage })
  await fetchData()
}

async function fetchData() {
  const res = await api.get('/leads')
  kanban.value = res.data.kanban
  stages.value = res.data.stages
}

async function createLead() {
  if (!form.value.name) return
  await api.post('/leads', form.value)
  showCreateModal.value = false
  form.value = { name: '', email: '', phone: '', brand: 'J PREP', school: '', source: 'Web' }
  fetchData()
}

async function exportCSV() {
  const res = await api.get('/leads/export', { responseType: 'blob' })
  const url = URL.createObjectURL(res.data)
  const a = document.createElement('a')
  a.href = url
  a.download = `leads_${new Date().toISOString().slice(0,10)}.csv`
  a.click()
}

onMounted(fetchData)
</script>