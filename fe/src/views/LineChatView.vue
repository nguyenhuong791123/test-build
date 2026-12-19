<template>
  <div class="h-full flex overflow-hidden">
    <!-- 左：コンタクト一覧 -->
    <div class="w-80 bg-surface border-r border-border flex flex-col flex-shrink-0">
      <div class="px-4 py-4 border-b border-border">
        <h2 class="section-title text-base">LINEチャット連携</h2>
        <div class="mt-3 flex gap-2">
          <select v-model="filterStatus" @change="fetchContacts" class="form-select flex-1 py-2 text-sm">
            <option value="">全ステータス</option>
            <option>未対応</option><option>対応中</option><option>対応済み</option>
          </select>
        </div>
      </div>
      <div class="flex-1 overflow-y-auto">
        <div v-if="contacts.length === 0" class="text-center text-text-secondary text-sm py-12">コンタクトなし</div>
        <div v-for="c in contacts" :key="c.id"
          @click="selectContact(c)"
          class="px-4 py-3.5 border-b border-border cursor-pointer transition-colors hover:bg-background"
          :class="{ 'bg-primary-light': selectedContact?.id === c.id }">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-success-light rounded-full flex items-center justify-center flex-shrink-0">
              <span class="text-success font-semibold">{{ c.display_name.charAt(0) }}</span>
            </div>
            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-text-primary truncate">{{ c.display_name }}</span>
                <span :class="statusBadge(c.status)" class="ml-2 flex-shrink-0">{{ c.status }}</span>
              </div>
              <div class="text-xs text-text-secondary truncate mt-0.5">{{ c.last_message }}</div>
              <div class="text-xs text-text-secondary mt-0.5">{{ formatDt(c.last_message_at) }}</div>
              <div v-if="c.household_name" class="text-xs text-primary mt-0.5">🏠 {{ c.household_name }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 右：チャット画面 -->
    <div class="flex-1 flex flex-col">
      <div v-if="!selectedContact" class="flex-1 flex items-center justify-center text-text-secondary">
        <div class="text-center">
          <div class="text-5xl mb-4">💬</div>
          <p class="text-lg font-medium">コンタクトを選択してください</p>
          <p class="text-sm mt-2">左のリストから会話を選択します</p>
        </div>
      </div>

      <template v-else>
        <!-- チャットヘッダー -->
        <div class="bg-surface border-b border-border px-5 py-3 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 bg-success-light rounded-full flex items-center justify-center">
              <span class="text-success font-semibold">{{ selectedContact.display_name.charAt(0) }}</span>
            </div>
            <div>
              <div class="text-sm font-semibold text-text-primary">{{ selectedContact.display_name }}</div>
              <div class="text-xs text-text-secondary">{{ selectedContact.household_name ?? '世帯未紐付け' }}</div>
            </div>
          </div>
          <div class="flex gap-2">
            <button @click="showLinkModal = true" class="btn-secondary text-xs py-1.5 px-3">🏠 世帯に紐付ける</button>
            <button @click="resolve" class="btn-primary text-xs py-1.5 px-3" :disabled="selectedContact.status === '対応済み'">✓ 対応済みにする</button>
          </div>
        </div>

        <!-- メッセージ -->
        <div ref="chatArea" class="flex-1 overflow-y-auto p-5 space-y-3 bg-background">
          <div v-for="msg in messages" :key="msg.id" class="flex" :class="msg.direction === 'outbound' ? 'justify-end' : 'justify-start'">
            <div class="max-w-xs lg:max-w-sm">
              <div class="px-4 py-2.5 rounded-card text-sm"
                :class="msg.direction === 'outbound' ? 'bg-primary text-white rounded-br-sm' : 'bg-surface text-text-primary shadow-subtle rounded-bl-sm'">
                {{ msg.body }}
              </div>
              <div class="text-xs text-text-secondary mt-1" :class="msg.direction === 'outbound' ? 'text-right' : 'text-left'">
                {{ formatDt(msg.sent_at) }}
              </div>
            </div>
          </div>
        </div>

        <!-- 入力エリア -->
        <div class="bg-surface border-t border-border p-4">
          <!-- テンプレート -->
          <div class="flex gap-2 mb-3 flex-wrap">
            <span class="text-xs text-text-secondary self-center">定型文：</span>
            <button v-for="t in templates" :key="t.id" @click="messageInput = t.body"
              class="text-xs px-3 py-1 bg-primary-light text-primary rounded-full hover:bg-primary hover:text-white transition-colors">
              {{ t.name }}
            </button>
          </div>
          <div class="flex gap-3">
            <textarea
              v-model="messageInput"
              class="form-input flex-1 h-20 resize-none text-sm"
              placeholder="メッセージを入力してEnter または 送信ボタン"
              @keydown.ctrl.enter="sendMessage"
            ></textarea>
            <div class="flex flex-col gap-2">
              <button @click="sendMessage" :disabled="!messageInput.trim()" class="btn-primary h-full px-5 disabled:opacity-50">
                送信
              </button>
            </div>
          </div>
          <div class="text-xs text-text-secondary mt-1">Ctrl + Enter で送信</div>
        </div>
      </template>
    </div>

    <!-- 世帯紐付けモーダル -->
    <div v-if="showLinkModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
      <div class="bg-surface rounded-card shadow-subtle-md w-full max-w-sm p-6">
        <h2 class="section-title mb-5">世帯に紐付ける</h2>
        <div>
          <label class="form-label">世帯ID</label>
          <input v-model.number="linkHouseholdId" type="number" class="form-input" placeholder="世帯IDを入力" />
        </div>
        <div class="flex justify-end gap-3 mt-6">
          <button @click="showLinkModal = false" class="btn-ghost">キャンセル</button>
          <button @click="linkHousehold" class="btn-primary">紐付ける</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, nextTick, onMounted } from 'vue'
import api from '@/api/client'

const contacts = ref<any[]>([])
const selectedContact = ref<any>(null)
const messages = ref<any[]>([])
const templates = ref<any[]>([])
const filterStatus = ref('')
const messageInput = ref('')
const chatArea = ref<HTMLElement>()
const showLinkModal = ref(false)
const linkHouseholdId = ref<number>(0)

function statusBadge(s: string): string {
  return { 未対応: 'badge-high text-xs', 対応中: 'badge-medium text-xs', 対応済み: 'badge bg-border text-text-secondary text-xs' }[s] ?? 'badge-info text-xs'
}
function formatDt(dt: string): string {
  return new Date(dt).toLocaleString('ja-JP', { month: 'numeric', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}

async function fetchContacts() {
  const res = await api.get('/line-contacts', { params: { status: filterStatus.value } })
  contacts.value = res.data.data
}

async function selectContact(c: any) {
  selectedContact.value = c
  const res = await api.get(`/line-contacts/${c.id}/messages`)
  messages.value = res.data.data
  templates.value = res.data.templates
  await nextTick()
  if (chatArea.value) chatArea.value.scrollTop = chatArea.value.scrollHeight
}

async function sendMessage() {
  if (!messageInput.value.trim() || !selectedContact.value) return
  await api.post(`/line-contacts/${selectedContact.value.id}/send`, { message: messageInput.value })
  messageInput.value = ''
  await selectContact(selectedContact.value)
}

async function linkHousehold() {
  if (!linkHouseholdId.value) return
  await api.post(`/line-contacts/${selectedContact.value.id}/link-household`, { household_id: linkHouseholdId.value })
  showLinkModal.value = false
  await fetchContacts()
  if (selectedContact.value) {
    const updated = contacts.value.find(c => c.id === selectedContact.value.id)
    if (updated) selectedContact.value = updated
  }
}

async function resolve() {
  if (!selectedContact.value) return
  await api.patch(`/line-contacts/${selectedContact.value.id}/resolve`, {})
  await fetchContacts()
  selectedContact.value = { ...selectedContact.value, status: '対応済み' }
}

onMounted(fetchContacts)
</script>