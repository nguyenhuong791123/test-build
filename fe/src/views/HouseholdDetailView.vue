<template>
  <div class="h-full flex flex-col">
    <!-- ヘッダー -->
    <div class="bg-surface border-b border-border px-6 py-4 flex items-center gap-4">
      <router-link to="/households" class="text-text-secondary hover:text-primary text-sm">← 世帯一覧</router-link>
      <span class="text-border">|</span>
      <h1 class="page-title text-xl">{{ household?.name ?? '読み込み中...' }}</h1>
      <span v-if="household" class="badge-info ml-2">{{ household.brand }}</span>
      <span v-if="household?.churn_risk_level" :class="riskBadge(household.churn_risk_level)" class="ml-1">
        退塾リスク {{ riskLabel(household.churn_risk_level) }}
      </span>
      <div class="ml-auto">
        <button @click="showEditModal = true" class="btn-secondary text-sm">世帯情報を編集</button>
      </div>
    </div>

    <!-- スプリットペイン -->
    <div class="flex-1 flex overflow-hidden">
      <!-- 左：世帯情報 -->
      <div class="w-72 bg-surface border-r border-border overflow-y-auto p-5 space-y-5 flex-shrink-0">
        <div>
          <h3 class="text-xs font-semibold text-text-secondary uppercase tracking-wider mb-3">世帯サマリー</h3>
          <div class="space-y-2 text-sm">
            <div class="flex justify-between"><span class="text-text-secondary">校舎</span><span class="font-medium">{{ household?.school }}</span></div>
            <div class="flex justify-between"><span class="text-text-secondary">ブランド</span><span class="font-medium">{{ household?.brand }}</span></div>
            <div class="flex justify-between"><span class="text-text-secondary">備考</span><span class="text-text-secondary">{{ household?.notes || 'なし' }}</span></div>
          </div>
        </div>

        <!-- メンバー一覧 -->
        <div>
          <h3 class="text-xs font-semibold text-text-secondary uppercase tracking-wider mb-3">世帯メンバー</h3>
          <div class="space-y-2">
            <div v-for="m in members" :key="m.id"
              class="flex items-center gap-3 p-3 bg-background rounded-btn">
              <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm"
                :class="m.type === 'guardian' ? 'bg-primary-light text-primary' : 'bg-warning-light text-warning'">
                {{ m.type === 'guardian' ? '👤' : '🎒' }}
              </div>
              <div>
                <div class="text-sm font-medium text-text-primary">{{ m.name }}</div>
                <div class="text-xs text-text-secondary">{{ m.relationship }} {{ m.grade ? `・${m.grade}` : '' }}</div>
              </div>
            </div>
          </div>
        </div>

        <!-- 退塾リスクスコア -->
        <div>
          <h3 class="text-xs font-semibold text-text-secondary uppercase tracking-wider mb-3">退塾リスク分析</h3>
          <div class="text-center mb-3">
            <div class="text-4xl font-bold" :class="riskColor(household?.churn_risk_level)">
              {{ household?.churn_risk_score ? Math.round(household.churn_risk_score * 100) : '--' }}
            </div>
            <div class="text-xs text-text-secondary">/ 100</div>
          </div>
          <div v-if="shap.length > 0">
            <div class="text-xs text-text-secondary mb-2">要因（SHAP）</div>
            <div class="space-y-1.5">
              <div v-for="s in shap" :key="s.feature" class="flex items-center gap-2">
                <span class="text-xs text-text-secondary w-24 truncate">{{ s.feature }}</span>
                <div class="flex-1 bg-background rounded-full h-2 overflow-hidden">
                  <div class="h-full rounded-full transition-all"
                    :class="s.value > 0 ? 'bg-danger' : 'bg-success'"
                    :style="{ width: Math.abs(s.value) * 100 + '%' }"></div>
                </div>
                <span class="text-xs font-mono" :class="s.value > 0 ? 'text-danger' : 'text-success'">
                  {{ s.value > 0 ? '+' : '' }}{{ s.value.toFixed(2) }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 中央：タイムライン -->
      <div class="flex-1 overflow-y-auto p-5">
        <div class="flex items-center justify-between mb-4">
          <h2 class="section-title">コンタクト履歴タイムライン</h2>
          <button @click="showContactModal = true" class="btn-primary text-sm">＋ 対応履歴を追加</button>
        </div>
        <div class="space-y-4">
          <div v-if="timeline.length === 0" class="text-center text-text-secondary py-12">
            対応履歴がありません
          </div>
          <div v-for="log in timeline" :key="log.id" class="flex gap-4">
            <div class="flex flex-col items-center">
              <div class="w-9 h-9 rounded-full flex items-center justify-center text-sm flex-shrink-0"
                :class="channelColor(log.channel)">
                {{ channelIcon(log.channel) }}
              </div>
              <div class="w-px flex-1 bg-border mt-2 mb-1"></div>
            </div>
            <div class="pb-5 flex-1">
              <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-semibold text-text-secondary">{{ log.channel }}</span>
                <span class="text-xs text-text-secondary">・{{ log.staff_name ?? 'スタッフ' }}</span>
                <span class="ml-auto text-xs text-text-secondary">{{ formatDt(log.contacted_at) }}</span>
              </div>
              <div class="bg-surface border border-border rounded-btn p-3 text-sm text-text-primary shadow-subtle">
                {{ log.content }}
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 右：タスク・アラート -->
      <div class="w-72 bg-surface border-l border-border overflow-y-auto p-5 space-y-5 flex-shrink-0">
        <div>
          <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs font-semibold text-text-secondary uppercase tracking-wider">タスク</h3>
            <button @click="showTaskModal = true" class="text-xs text-primary hover:text-primary-dark">＋ 追加</button>
          </div>
          <div class="space-y-2">
            <div v-if="tasks.length === 0" class="text-xs text-text-secondary">タスクなし</div>
            <div v-for="t in tasks" :key="t.id"
              class="p-3 bg-background rounded-btn flex items-start gap-2">
              <input type="checkbox" class="mt-0.5 w-4 h-4 accent-primary" />
              <div class="flex-1 min-w-0">
                <div class="text-sm font-medium text-text-primary">{{ t.title }}</div>
                <div class="text-xs text-text-secondary">期限: {{ t.due_date }}</div>
              </div>
              <span :class="priorityBadge(t.priority)">{{ priorityLabel(t.priority) }}</span>
            </div>
          </div>
        </div>

        <!-- AI提案 -->
        <div>
          <h3 class="text-xs font-semibold text-text-secondary uppercase tracking-wider mb-3">AI次善アクション</h3>
          <div class="space-y-2">
            <div class="p-3 bg-primary-light rounded-btn">
              <div class="text-xs font-semibold text-primary mb-1">📋 保護者面談の設定</div>
              <div class="text-xs text-text-secondary">欠席が3回以上継続しています</div>
              <button class="mt-2 text-xs btn-primary py-1 px-3">タスク化する</button>
            </div>
            <div class="p-3 bg-warning-light rounded-btn">
              <div class="text-xs font-semibold text-warning mb-1">💬 LINE個別フォロー</div>
              <div class="text-xs text-text-secondary">振替未消化が2週間以上です</div>
              <button class="mt-2 text-xs btn-secondary py-1 px-3">タスク化する</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 対応履歴追加モーダル -->
    <div v-if="showContactModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
      <div class="bg-surface rounded-card shadow-subtle-md w-full max-w-md p-6">
        <h2 class="section-title mb-5">対応履歴を追加</h2>
        <div class="space-y-4">
          <div>
            <label class="form-label">チャネル</label>
            <select v-model="contactForm.channel" class="form-select">
              <option>電話</option><option>LINE</option><option>対面</option><option>メール</option><option>Web</option>
            </select>
          </div>
          <div>
            <label class="form-label">内容 <span class="text-danger">*</span></label>
            <textarea v-model="contactForm.content" class="form-input h-24 resize-none" placeholder="対応内容を入力"></textarea>
          </div>
        </div>
        <div class="flex justify-end gap-3 mt-6">
          <button @click="showContactModal = false" class="btn-ghost">キャンセル</button>
          <button @click="addContact" class="btn-primary">追加する</button>
        </div>
      </div>
    </div>

    <!-- タスク追加モーダル -->
    <div v-if="showTaskModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
      <div class="bg-surface rounded-card shadow-subtle-md w-full max-w-md p-6">
        <h2 class="section-title mb-5">タスクを追加</h2>
        <div class="space-y-4">
          <div>
            <label class="form-label">タイトル <span class="text-danger">*</span></label>
            <input v-model="taskForm.title" type="text" class="form-input" placeholder="タスクのタイトル" />
          </div>
          <div>
            <label class="form-label">期限</label>
            <input v-model="taskForm.due_date" type="date" class="form-input" />
          </div>
          <div>
            <label class="form-label">優先度</label>
            <select v-model="taskForm.priority" class="form-select">
              <option value="high">高</option><option value="medium">中</option><option value="low">低</option>
            </select>
          </div>
        </div>
        <div class="flex justify-end gap-3 mt-6">
          <button @click="showTaskModal = false" class="btn-ghost">キャンセル</button>
          <button @click="addTask" class="btn-primary">追加する</button>
        </div>
      </div>
    </div>

    <!-- 編集モーダル -->
    <div v-if="showEditModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
      <div class="bg-surface rounded-card shadow-subtle-md w-full max-w-md p-6">
        <h2 class="section-title mb-5">世帯情報を編集</h2>
        <div class="space-y-4">
          <div>
            <label class="form-label">世帯名</label>
            <input v-model="editForm.name" type="text" class="form-input" />
          </div>
          <div>
            <label class="form-label">ブランド</label>
            <select v-model="editForm.brand" class="form-select">
              <option>J PREP</option><option>Kids A+</option><option>Sunnyside</option>
            </select>
          </div>
          <div>
            <label class="form-label">校舎</label>
            <input v-model="editForm.school" type="text" class="form-input" />
          </div>
          <div>
            <label class="form-label">備考</label>
            <textarea v-model="editForm.notes" class="form-input h-20 resize-none"></textarea>
          </div>
        </div>
        <div class="flex justify-end gap-3 mt-6">
          <button @click="showEditModal = false" class="btn-ghost">キャンセル</button>
          <button @click="updateHousehold" class="btn-primary">保存する</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/api/client'

const route = useRoute()
const id = route.params.id as string

const household = ref<any>(null)
const members = ref<any[]>([])
const timeline = ref<any[]>([])
const tasks = ref<any[]>([])
const shap = ref<any[]>([])
const showContactModal = ref(false)
const showTaskModal = ref(false)
const showEditModal = ref(false)
const contactForm = ref({ channel: '電話', content: '' })
const taskForm = ref({ title: '', due_date: '', priority: 'medium' })
const editForm = ref({ name: '', brand: '', school: '', notes: '' })

function riskBadge(l: string) { return { high: 'badge-high', medium: 'badge-medium', low: 'badge-low' }[l] ?? 'badge-info' }
function riskLabel(l: string) { return { high: '高', medium: '中', low: '低' }[l] ?? l }
function riskColor(l?: string) { return { high: 'text-danger', medium: 'text-warning', low: 'text-success' }[l ?? ''] ?? 'text-text-primary' }
function priorityBadge(p: string) { return { high: 'badge-high', medium: 'badge-medium', low: 'badge-low' }[p] ?? 'badge-info' }
function priorityLabel(p: string) { return { high: '高', medium: '中', low: '低' }[p] ?? p }
function channelIcon(c: string) { return { 電話: '📞', LINE: '💬', 対面: '🤝', メール: '📧', Web: '🌐' }[c] ?? '•' }
function channelColor(c: string) { return { LINE: 'bg-success-light text-success', 電話: 'bg-primary-light text-primary', 対面: 'bg-warning-light text-warning', メール: 'bg-background text-text-secondary', Web: 'bg-background text-text-secondary' }[c] ?? 'bg-background text-text-secondary' }
function formatDt(dt: string) { return new Date(dt).toLocaleString('ja-JP', { month: 'numeric', day: 'numeric', hour: '2-digit', minute: '2-digit' }) }

async function fetchAll() {
  const [hRes, tlRes, tRes] = await Promise.all([
    api.get(`/households/${id}`),
    api.get(`/households/${id}/timeline`),
    api.get(`/households/${id}/tasks`),
  ])
  household.value = hRes.data.household
  members.value = hRes.data.members
  shap.value = hRes.data.shap
  timeline.value = tlRes.data.data
  tasks.value = tRes.data.data
  editForm.value = { name: household.value.name, brand: household.value.brand, school: household.value.school, notes: household.value.notes ?? '' }
}

async function addContact() {
  if (!contactForm.value.content) return
  await api.post(`/households/${id}/contacts`, contactForm.value)
  showContactModal.value = false
  contactForm.value = { channel: '電話', content: '' }
  const res = await api.get(`/households/${id}/timeline`)
  timeline.value = res.data.data
}

async function addTask() {
  if (!taskForm.value.title) return
  await api.post(`/households/${id}/tasks`, taskForm.value)
  showTaskModal.value = false
  taskForm.value = { title: '', due_date: '', priority: 'medium' }
  const res = await api.get(`/households/${id}/tasks`)
  tasks.value = res.data.data
}

async function updateHousehold() {
  await api.put(`/households/${id}`, editForm.value)
  showEditModal.value = false
  await fetchAll()
}

onMounted(fetchAll)
</script>