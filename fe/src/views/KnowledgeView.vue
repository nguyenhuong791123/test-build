<template>
  <AppLayout>
    <div class="knowledge-page">
      <div class="knowledge-layout">
        <!-- 検索エリア -->
        <div class="search-panel">
          <div class="card search-card">
            <h2 class="search-title">📚 RAGナレッジ検索</h2>
            <p class="search-desc">規約・料金・手続きについて自然言語で質問できます</p>

            <div class="search-input-wrap">
              <textarea
                v-model="query"
                class="form-textarea search-textarea"
                placeholder="例：体験授業のキャンセルはいつまで可能ですか？"
                rows="3"
                @keydown.enter.ctrl="handleSearch"
              ></textarea>
              <div class="search-actions">
                <button class="btn btn--secondary" @click="clearSearch">クリア</button>
                <button class="btn btn--primary" @click="handleSearch" :disabled="searching || !query.trim()">
                  <span v-if="searching" class="spinner" style="width:16px;height:16px;border-width:2px"></span>
                  🔍 検索する
                </button>
              </div>
            </div>

            <!-- 検索結果 -->
            <div v-if="result" class="result-panel">
              <div class="result-query">「{{ result.query }}」の検索結果</div>

              <div class="result-answer">
                <div class="result-answer__label">💡 回答</div>
                <div class="result-answer__text">{{ result.answer }}</div>
              </div>

              <div v-if="result.sources?.length" class="result-sources">
                <div class="result-sources__label">📄 引用元</div>
                <div v-for="src in result.sources" :key="src.name" class="source-item">
                  <span class="badge badge--info">{{ src.name }}</span>
                  <span class="source-page">p.{{ src.page }}</span>
                </div>
              </div>

              <div class="feedback-panel">
                <span class="feedback-label">この回答は役立ちましたか？</span>
                <button
                  class="feedback-btn"
                  :class="{ active: feedback === 'helpful' }"
                  @click="sendFeedback('helpful')"
                >👍 役立った</button>
                <button
                  class="feedback-btn"
                  :class="{ active: feedback === 'not_helpful' }"
                  @click="sendFeedback('not_helpful')"
                >👎 役立たなかった</button>
              </div>
            </div>

            <div v-if="!result && !searching" class="search-hint">
              <div class="hint-items">
                <div class="hint-label">よくある質問</div>
                <button v-for="q in suggestedQueries" :key="q" class="hint-btn" @click="queryAndSearch(q)">
                  {{ q }}
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- 検索履歴 -->
        <div class="history-panel">
          <div class="card">
            <h3 class="history-title">🕐 検索履歴</h3>
            <div v-if="history.length" class="history-list">
              <div
                v-for="h in history"
                :key="h.id"
                class="history-item"
                @click="queryAndSearch(h.query)"
              >
                <div class="history-query">{{ h.query }}</div>
                <div class="history-meta">
                  <span class="history-date">{{ formatDate(h.created_at) }}</span>
                  <span v-if="h.feedback" :class="`badge badge--${h.feedback === 'helpful' ? 'success' : 'danger'}`" style="font-size:10px">
                    {{ h.feedback === 'helpful' ? '👍' : '👎' }}
                  </span>
                </div>
              </div>
            </div>
            <div v-else class="empty-state" style="padding:30px 0">
              <p style="font-size:13px">検索履歴がありません</p>
            </div>
          </div>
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
const query = ref('')
const result = ref<any>(null)
const history = ref<any[]>([])
const searching = ref(false)
const feedback = ref('')

const suggestedQueries = [
  '入塾手続きに必要な書類は？',
  '欠席・振替のルールを教えてください',
  '月謝の料金体系について',
  '退塾手続きの方法は？',
  'Sunnysideの対象年齢は？',
]

async function handleSearch() {
  if (!query.value.trim()) return
  searching.value = true
  result.value = null
  feedback.value = ''
  try {
    const res = await api.post('/knowledge/search', { query: query.value })
    result.value = res.data
    loadHistory()
  } catch { toastStore.show('検索に失敗しました', 'error') }
  finally { searching.value = false }
}

async function queryAndSearch(q: string) {
  query.value = q
  await handleSearch()
}

function clearSearch() { query.value = ''; result.value = null; feedback.value = '' }

async function sendFeedback(fb: string) {
  if (!result.value?.id) return
  feedback.value = fb
  try {
    await api.post(`/knowledge/feedback/${result.value.id}`, { feedback: fb })
    toastStore.show('フィードバックを送信しました')
    loadHistory()
  } catch {}
}

async function loadHistory() {
  try {
    const res = await api.get('/knowledge/history')
    history.value = res.data
  } catch {}
}

function formatDate(d: string) { return dayjs(d).format('M/D HH:mm') }

onMounted(loadHistory)
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;

.knowledge-page { max-width: 1100px; }

.knowledge-layout {
  display: grid;
  grid-template-columns: 1fr 280px;
  gap: 20px;
  align-items: start;
}

.search-card { padding: 28px; }
.search-title { font-size: $font-size-2xl; font-weight: 700; margin-bottom: 6px; }
.search-desc { font-size: $font-size-sm; color: $color-text-secondary; margin-bottom: 20px; }

.search-textarea { font-size: $font-size-base; resize: none; }

.search-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 10px;
}

.result-panel {
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid $color-border;
}

.result-query { font-size: 13px; color: $color-text-secondary; margin-bottom: 16px; }

.result-answer {
  background: rgba($color-primary, 0.05);
  border-left: 4px solid $color-primary;
  border-radius: 0 $border-radius-btn $border-radius-btn 0;
  padding: 16px 20px;
  margin-bottom: 16px;

  &__label { font-size: 12px; font-weight: 700; color: $color-primary; margin-bottom: 8px; letter-spacing: 0.05em; }
  &__text { font-size: $font-size-base; line-height: 1.8; color: $color-text-primary; }
}

.result-sources { margin-bottom: 16px; }
.result-sources__label { font-size: 12px; font-weight: 600; color: $color-text-secondary; margin-bottom: 8px; }
.source-item { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
.source-page { font-size: 12px; color: $color-text-secondary; }

.feedback-panel { display: flex; align-items: center; gap: 10px; }
.feedback-label { font-size: 13px; color: $color-text-secondary; }
.feedback-btn {
  padding: 6px 14px; border: 1px solid $color-border; border-radius: $border-radius-btn;
  background: $color-surface; font-size: 13px; cursor: pointer; font-family: $font-family-base;
  transition: all 0.2s;
  &:hover { background: $color-background; }
  &.active { background: rgba($color-primary, 0.1); border-color: $color-primary; color: $color-primary; }
}

.search-hint { margin-top: 24px; }
.hint-label { font-size: 13px; font-weight: 600; color: $color-text-secondary; margin-bottom: 10px; }
.hint-items { display: flex; flex-direction: column; gap: 8px; }
.hint-btn {
  text-align: left; padding: 10px 14px; border: 1px solid $color-border; border-radius: $border-radius-btn;
  background: $color-surface; font-size: 13px; cursor: pointer; font-family: $font-family-base;
  color: $color-primary; transition: all 0.2s;
  &:hover { background: rgba($color-primary, 0.05); border-color: $color-primary; }
}

.history-title { font-size: 15px; font-weight: 600; margin-bottom: 14px; }
.history-list { display: flex; flex-direction: column; }
.history-item {
  padding: 10px 0; border-bottom: 1px solid rgba($color-border, 0.6); cursor: pointer;
  transition: all 0.15s;
  &:last-child { border-bottom: none; }
  &:hover { .history-query { color: $color-primary; } }
}
.history-query { font-size: 13px; color: $color-text-primary; margin-bottom: 4px; line-height: 1.4; }
.history-meta { display: flex; align-items: center; gap: 8px; }
.history-date { font-size: 11px; color: $color-text-secondary; }
</style>