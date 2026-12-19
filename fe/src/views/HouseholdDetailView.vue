<template>
  <AppLayout>
    <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
    <div v-else-if="household" class="detail-layout">

      <!-- 左ペイン：世帯情報 -->
      <aside class="detail-left">
        <div class="card">
          <div class="household-header">
            <div class="household-avatar">{{ household.name?.charAt(0) }}</div>
            <div>
              <h2 class="household-name">{{ household.name }}</h2>
              <span class="badge badge--info">{{ household.branch?.brand }}</span>
              <span class="badge badge--neutral ml-1">{{ household.branch?.name }}</span>
            </div>
          </div>

          <div class="info-section">
            <div class="info-row"><span class="info-label">電話番号</span><span>{{ household.phone || '—' }}</span></div>
            <div class="info-row"><span class="info-label">メール</span><span>{{ household.email || '—' }}</span></div>
            <div class="info-row"><span class="info-label">住所</span><span>{{ household.address || '—' }}</span></div>
          </div>

          <button class="btn btn--secondary" style="width:100%" @click="showEditModal = true">✏️ 世帯情報を編集</button>
        </div>

        <!-- 保護者 -->
        <div class="card mt-3">
          <h3 class="section-title">保護者</h3>
          <div v-for="p in household.parents" :key="p.id" class="member-item">
            <div class="member-avatar">{{ p.name?.charAt(0) }}</div>
            <div>
              <div class="member-name">{{ p.name }}</div>
              <div class="member-sub">{{ p.relationship }} / {{ p.phone }}</div>
            </div>
          </div>
        </div>

        <!-- 生徒 -->
        <div class="card mt-3">
          <h3 class="section-title">在籍生徒</h3>
          <div v-for="s in household.students" :key="s.id" class="member-item">
            <div class="member-avatar member-avatar--student">{{ s.name?.charAt(0) }}</div>
            <div>
              <div class="member-name">{{ s.name }}</div>
              <div class="member-sub">{{ s.grade }} / {{ s.branch?.name }}</div>
              <span :class="`badge badge--${statusBadge(s.status)}`">{{ statusLabel(s.status) }}</span>
            </div>
          </div>
        </div>

        <!-- 退塾リスク -->
        <div class="card mt-3" v-if="household.churn_prediction">
          <h3 class="section-title">退塾リスクスコア</h3>
          <div class="risk-score">
            <div class="risk-score__value" :class="`risk-${household.churn_prediction.risk_level}`">
              {{ Math.round(household.churn_prediction.risk_score * 100) }}%
            </div>
            <span :class="`badge badge--${household.churn_prediction.risk_level}`">
              {{ riskLabel(household.churn_prediction.risk_level) }}
            </span>
          </div>
          <div class="shap-chart">
            <div class="shap-title">リスク要因（SHAP）</div>
            <div
              v-for="(sv, i) in household.churn_prediction.shap_values"
              :key="i"
              class="shap-bar"
            >
              <span class="shap-feature">{{ sv.feature }}</span>
              <div class="shap-bar__track">
                <div
                  class="shap-bar__fill"
                  :class="sv.value > 0 ? 'shap-bar__fill--positive' : 'shap-bar__fill--negative'"
                  :style="`width:${Math.abs(sv.value) * 200}px`"
                ></div>
              </div>
              <span class="shap-val" :class="sv.value > 0 ? 'text-danger' : 'text-primary'">
                {{ sv.value > 0 ? '+' : '' }}{{ sv.value.toFixed(2) }}
              </span>
            </div>
          </div>
        </div>
      </aside>

      <!-- 中央：タイムライン -->
      <main class="detail-center">
        <div class="card">
          <div class="timeline-header">
            <h3 class="section-title">コンタクト履歴</h3>
            <button class="btn btn--primary btn--sm" @click="showContactModal = true">＋ 対応履歴を追加</button>
          </div>
          <div class="timeline">
            <div v-for="c in household.contact_histories" :key="c.id" class="timeline-item">
              <div class="timeline-dot" :class="`timeline-dot--${channelColor(c.channel)}`"></div>
              <div class="timeline-content">
                <div class="timeline-meta">
                  <span class="badge badge--info">{{ c.channel }}</span>
                  <span class="badge badge--neutral">{{ c.direction === 'inbound' ? '受信' : '送信' }}</span>
                  <span class="timeline-date">{{ formatDate(c.created_at) }}</span>
                  <span class="timeline-user">{{ c.user?.name }}</span>
                </div>
                <div class="timeline-summary">{{ c.summary }}</div>
                <div v-if="c.detail" class="timeline-detail">{{ c.detail }}</div>
              </div>
            </div>
            <div v-if="!household.contact_histories?.length" class="empty-state" style="padding:40px 0">
              <div class="empty-icon">📝</div>
              <p>対応履歴がまだありません</p>
            </div>
          </div>
        </div>
      </main>

      <!-- 右ペイン：タスク・AI提案 -->
      <aside class="detail-right">
        <div class="card">
          <div class="timeline-header">
            <h3 class="section-title">タスク</h3>
            <button class="btn btn--primary btn--sm" @click="showTaskModal = true">＋ 追加</button>
          </div>
          <div class="task-list">
            <div v-for="t in household.tasks" :key="t.id" class="task-item">
              <span :class="`priority-dot priority-dot--${t.priority}`"></span>
              <div class="task-info">
                <div class="task-title">{{ t.title }}</div>
                <div class="task-meta">{{ t.due_date }} / {{ t.assigned_user?.name }}</div>
              </div>
              <span :class="`badge badge--${taskStatusBadge(t.status)}`">{{ taskStatusLabel(t.status) }}</span>
            </div>
            <div v-if="!household.tasks?.length" class="empty-state" style="padding:20px 0">
              <p style="font-size:13px">タスクはありません</p>
            </div>
          </div>
        </div>

        <!-- AI提案 -->
        <div class="card mt-3" v-if="household.churn_prediction?.nba_actions?.length">
          <h3 class="section-title">🤖 AI 次善アクション提案</h3>
          <div class="nba-list">
            <div v-for="(action, i) in household.churn_prediction.nba_actions" :key="i" class="nba-item">
              <span class="nba-num">{{ i + 1 }}</span>
              <span>{{ action }}</span>
            </div>
          </div>
          <button class="btn btn--primary" style="width:100%;margin-top:12px;justify-content:center" @click="createNbaTask">
            タスクとして登録
          </button>
        </div>
      </aside>
    </div>

    <!-- コンタクト追加モーダル -->
    <div v-if="showContactModal" class="modal-overlay" @click.self="showContactModal = false">
      <div class="modal">
        <div class="modal__header">
          <h2>対応履歴を追加</h2>
          <button class="close-btn" @click="showContactModal = false">✕</button>
        </div>
        <div class="modal__body">
          <div class="form-group">
            <label class="form-label">チャネル</label>
            <select v-model="contactForm.channel" class="form-select">
              <option value="LINE">LINE</option>
              <option value="phone">電話</option>
              <option value="visit">来校</option>
              <option value="email">メール</option>
              <option value="web">Web</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">方向</label>
            <select v-model="contactForm.direction" class="form-select">
              <option value="inbound">受信（保護者→塾）</option>
              <option value="outbound">送信（塾→保護者）</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">概要</label>
            <input v-model="contactForm.summary" class="form-input" placeholder="対応内容の概要" />
          </div>
          <div class="form-group">
            <label class="form-label">詳細</label>
            <textarea v-model="contactForm.detail" class="form-textarea" placeholder="詳細メモ（任意）"></textarea>
          </div>
        </div>
        <div class="modal__footer">
          <button class="btn btn--secondary" @click="showContactModal = false">キャンセル</button>
          <button class="btn btn--primary" @click="addContact">追加する</button>
        </div>
      </div>
    </div>

    <!-- タスク追加モーダル -->
    <div v-if="showTaskModal" class="modal-overlay" @click.self="showTaskModal = false">
      <div class="modal">
        <div class="modal__header">
          <h2>タスクを追加</h2>
          <button class="close-btn" @click="showTaskModal = false">✕</button>
        </div>
        <div class="modal__body">
          <div class="form-group">
            <label class="form-label">タイトル</label>
            <input v-model="taskForm.title" class="form-input" placeholder="タスクの内容" />
          </div>
          <div class="form-group">
            <label class="form-label">期限</label>
            <input v-model="taskForm.due_date" class="form-input" type="date" />
          </div>
          <div class="form-group">
            <label class="form-label">優先度</label>
            <select v-model="taskForm.priority" class="form-select">
              <option value="high">高</option>
              <option value="medium">中</option>
              <option value="low">低</option>
            </select>
          </div>
        </div>
        <div class="modal__footer">
          <button class="btn btn--secondary" @click="showTaskModal = false">キャンセル</button>
          <button class="btn btn--primary" @click="addTask">追加する</button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppLayout from '@/components/layout/AppLayout.vue'
import api from '@/api/client'
import { useToastStore } from '@/stores/toast'
import dayjs from 'dayjs'

const route = useRoute()
const toastStore = useToastStore()
const household = ref<any>(null)
const loading = ref(true)
const showContactModal = ref(false)
const showTaskModal = ref(false)
const showEditModal = ref(false)

const contactForm = ref({ channel: 'LINE', direction: 'inbound', summary: '', detail: '' })
const taskForm = ref({ title: '', due_date: '', priority: 'medium' })

async function load() {
  loading.value = true
  try {
    const res = await api.get(`/households/${route.params.id}`)
    household.value = res.data
  } finally { loading.value = false }
}

async function addContact() {
  try {
    await api.post(`/households/${route.params.id}/contacts`, contactForm.value)
    toastStore.show('対応履歴を追加しました')
    showContactModal.value = false
    contactForm.value = { channel: 'LINE', direction: 'inbound', summary: '', detail: '' }
    load()
  } catch { toastStore.show('追加に失敗しました', 'error') }
}

async function addTask() {
  try {
    await api.post(`/households/${route.params.id}/tasks`, taskForm.value)
    toastStore.show('タスクを追加しました')
    showTaskModal.value = false
    taskForm.value = { title: '', due_date: '', priority: 'medium' }
    load()
  } catch { toastStore.show('追加に失敗しました', 'error') }
}

async function createNbaTask() {
  const actions = household.value?.churn_prediction?.nba_actions || []
  if (!actions.length) return
  taskForm.value = { title: actions[0], due_date: dayjs().add(3, 'day').format('YYYY-MM-DD'), priority: 'high' }
  await addTask()
}

function formatDate(d: string) { return dayjs(d).format('YYYY/MM/DD HH:mm') }
function channelColor(ch: string) { return { LINE: 'green', phone: 'blue', visit: 'orange', email: 'purple' }[ch] || 'gray' }
function riskLabel(l: string) { return { high: '高リスク', medium: '中リスク', low: '低リスク' }[l] || l }
function statusLabel(s: string) { return { enrolled: '在籍', trial: '体験中', withdrawn: '退塾', pending: '保留' }[s] || s }
function statusBadge(s: string) { return { enrolled: 'success', trial: 'info', withdrawn: 'danger', pending: 'warning' }[s] || 'neutral' }
function taskStatusLabel(s: string) { return { pending: '未着手', in_progress: '対応中', done: '完了' }[s] || s }
function taskStatusBadge(s: string) { return { pending: 'warning', in_progress: 'info', done: 'success' }[s] || 'neutral' }

onMounted(load)
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;

.detail-layout {
  display: grid;
  grid-template-columns: 280px 1fr 260px;
  gap: 16px;
  align-items: start;
}

.detail-left, .detail-right { display: flex; flex-direction: column; gap: 0; }

.loading-center { display: flex; justify-content: center; padding: 80px; }

.household-header { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }

.household-avatar {
  width: 44px; height: 44px;
  background: $color-primary; color: white;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; font-weight: 700; flex-shrink: 0;
}

.household-name { font-size: $font-size-lg; font-weight: 700; margin-bottom: 4px; }

.ml-1 { margin-left: 4px; }

.info-section { margin: 16px 0; }
.info-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid rgba($color-border, 0.6); font-size: $font-size-sm; }
.info-label { color: $color-text-secondary; }

.section-title { font-size: 15px; font-weight: 600; margin-bottom: 12px; }

.member-item { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid rgba($color-border, 0.5); &:last-child { border-bottom: none; } }
.member-avatar { width: 32px; height: 32px; background: $color-secondary; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 600; flex-shrink: 0; }
.member-avatar--student { background: #4A90D9; }
.member-name { font-size: 13px; font-weight: 600; }
.member-sub { font-size: 12px; color: $color-text-secondary; }

.risk-score { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
.risk-score__value { font-size: 32px; font-weight: 700; }
.risk-high { color: $color-danger; }
.risk-medium { color: $color-warning; }
.risk-low { color: $color-primary; }

.shap-chart { font-size: 12px; }
.shap-title { font-weight: 600; margin-bottom: 8px; color: $color-text-secondary; }
.shap-bar { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
.shap-feature { width: 130px; flex-shrink: 0; color: $color-text-primary; }
.shap-bar__track { flex: 1; height: 8px; background: $color-background; border-radius: 4px; overflow: hidden; }
.shap-bar__fill { height: 100%; border-radius: 4px; transition: width 0.3s; &--positive { background: $color-danger; } &--negative { background: $color-primary; } }
.shap-val { width: 40px; text-align: right; font-weight: 600; font-size: 11px; }

.mt-3 { margin-top: 12px; }

.timeline-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
.timeline { position: relative; padding-left: 20px; }
.timeline-item { position: relative; padding-bottom: 20px; padding-left: 16px; border-left: 2px solid $color-border; &:last-child { border-left: none; } }
.timeline-dot { position: absolute; left: -7px; top: 4px; width: 12px; height: 12px; border-radius: 50%; border: 2px solid white; }
.timeline-dot--green { background: $color-primary; }
.timeline-dot--blue { background: #4A90D9; }
.timeline-dot--orange { background: $color-warning; }
.timeline-dot--purple { background: #9B59B6; }
.timeline-dot--gray { background: $color-text-secondary; }
.timeline-meta { display: flex; align-items: center; gap: 6px; margin-bottom: 6px; flex-wrap: wrap; }
.timeline-date { font-size: 12px; color: $color-text-secondary; }
.timeline-user { font-size: 12px; color: $color-text-secondary; }
.timeline-summary { font-size: 13px; font-weight: 600; }
.timeline-detail { font-size: 12px; color: $color-text-secondary; margin-top: 4px; }

.task-list { display: flex; flex-direction: column; }
.task-item { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid rgba($color-border, 0.6); &:last-child { border-bottom: none; } }
.priority-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.priority-dot--high { background: $color-danger; }
.priority-dot--medium { background: $color-warning; }
.priority-dot--low { background: $color-primary; }
.task-info { flex: 1; }
.task-title { font-size: 13px; font-weight: 600; }
.task-meta { font-size: 11px; color: $color-text-secondary; }

.nba-list { display: flex; flex-direction: column; gap: 8px; }
.nba-item { display: flex; align-items: flex-start; gap: 10px; font-size: 13px; padding: 8px; background: rgba($color-primary, 0.05); border-radius: $border-radius-btn; }
.nba-num { width: 20px; height: 20px; background: $color-primary; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; flex-shrink: 0; }
</style>