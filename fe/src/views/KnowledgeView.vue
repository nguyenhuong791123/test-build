<template>
  <div class="min-h-full bg-background p-6">
    <div class="max-w-3xl mx-auto space-y-6">
      <div class="text-center">
        <h1 class="page-title">RAGナレッジ検索</h1>
        <p class="text-text-secondary text-sm mt-2">J PREPの規約・マニュアル・料金表をAIが検索します</p>
      </div>

      <!-- 検索フォーム -->
      <div class="card">
        <div class="flex gap-3">
          <input
            v-model="query"
            type="text"
            class="form-input flex-1 text-base py-3"
            placeholder="例：体験授業の予約方法は？退塾の手続きはどうすればいいですか？"
            @keyup.enter="search"
          />
          <button @click="search" :disabled="loading || !query.trim()" class="btn-primary px-6 disabled:opacity-50">
            {{ loading ? '検索中...' : '🔍 検索' }}
          </button>
          <button @click="clear" class="btn-ghost">クリア</button>
        </div>
        <div class="flex flex-wrap gap-2 mt-3">
          <span class="text-xs text-text-secondary">よく使われる質問：</span>
          <button v-for="q in suggestions" :key="q" @click="query = q; search()"
            class="text-xs px-3 py-1 bg-primary-light text-primary rounded-full hover:bg-primary hover:text-white transition-colors">
            {{ q }}
          </button>
        </div>
      </div>

      <!-- 検索結果 -->
      <div v-if="result" class="card">
        <div class="flex items-start gap-3 mb-4">
          <div class="w-8 h-8 bg-primary rounded-full flex items-center justify-center flex-shrink-0">
            <span class="text-white text-sm">AI</span>
          </div>
          <div class="flex-1">
            <div class="text-sm font-semibold text-primary mb-2">AI回答</div>
            <div class="text-sm text-text-primary leading-relaxed whitespace-pre-line bg-primary-light rounded-btn p-4">
              {{ result.answer }}
            </div>
          </div>
        </div>

        <!-- 引用元 -->
        <div class="border-t border-border pt-4">
          <div class="text-xs text-text-secondary mb-2">📄 参照ドキュメント</div>
          <div class="flex flex-wrap gap-2">
            <span v-for="src in result.sources" :key="src.document + src.page"
              class="badge-info flex items-center gap-1 cursor-pointer hover:bg-primary hover:text-white transition-colors">
              {{ src.document }} p.{{ src.page }}
            </span>
          </div>
        </div>

        <!-- フィードバック -->
        <div class="border-t border-border pt-4 mt-4">
          <div class="text-xs text-text-secondary mb-2">この回答は役に立ちましたか？</div>
          <div class="flex gap-3">
            <button @click="sendFeedback('helpful')" :disabled="feedbackSent"
              class="flex items-center gap-1.5 px-4 py-2 rounded-btn text-sm border transition-colors"
              :class="feedback === 'helpful' ? 'bg-success-light border-success text-success' : 'border-border text-text-secondary hover:bg-background'">
              👍 役立った
            </button>
            <button @click="sendFeedback('not_helpful')" :disabled="feedbackSent"
              class="flex items-center gap-1.5 px-4 py-2 rounded-btn text-sm border transition-colors"
              :class="feedback === 'not_helpful' ? 'bg-danger-light border-danger text-danger' : 'border-border text-text-secondary hover:bg-background'">
              👎 役立たなかった
            </button>
            <span v-if="feedbackSent" class="text-xs text-text-secondary self-center">フィードバックありがとうございます</span>
          </div>
        </div>
      </div>

      <!-- 検索履歴 -->
      <div v-if="history.length > 0" class="card">
        <h2 class="section-title mb-4">検索履歴</h2>
        <div class="space-y-2">
          <div v-for="h in history" :key="h.id"
            class="flex items-center gap-3 p-3 bg-background rounded-btn cursor-pointer hover:bg-primary-light transition-colors"
            @click="query = h.query">
            <span class="text-text-secondary">🕒</span>
            <div class="flex-1 min-w-0">
              <div class="text-sm font-medium text-text-primary truncate">{{ h.query }}</div>
              <div class="text-xs text-text-secondary">{{ formatDt(h.created_at) }}</div>
            </div>
            <span v-if="h.feedback === 'helpful'" class="text-success text-xs">👍</span>
            <span v-else-if="h.feedback === 'not_helpful'" class="text-danger text-xs">👎</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/api/client'

const query = ref('')
const loading = ref(false)
const result = ref<any>(null)
const history = ref<any[]>([])
const feedback = ref('')
const feedbackSent = ref(false)

const suggestions = ['体験授業の予約方法は？', '退塾手続きについて教えてください', '月謝の料金を教えてください', '振替授業の申込方法は？']

function formatDt(dt: string) { return new Date(dt).toLocaleDateString('ja-JP', { month: 'numeric', day: 'numeric', hour: '2-digit', minute: '2-digit' }) }

async function search() {
  if (!query.value.trim()) return
  loading.value = true
  result.value = null
  feedback.value = ''
  feedbackSent.value = false
  try {
    const res = await api.post('/knowledge/search', { query: query.value })
    result.value = res.data
    fetchHistory()
  } catch (e: any) {
    result.value = { answer: 'エラーが発生しました。もう一度お試しください。', sources: [] }
  } finally { loading.value = false }
}

function clear() { query.value = ''; result.value = null; feedback.value = ''; feedbackSent.value = false }

async function sendFeedback(fb: string) {
  if (!result.value || feedbackSent.value) return
  feedback.value = fb
  feedbackSent.value = true
  await api.post('/knowledge/feedback', { id: result.value.id, feedback: fb })
  fetchHistory()
}

async function fetchHistory() {
  const res = await api.get('/knowledge/history')
  history.value = res.data.data
}

onMounted(fetchHistory)
</script>