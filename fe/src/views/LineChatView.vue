<template>
  <AppLayout>
    <div class="line-chat-page">
      <!-- 左ペイン：コンタクト一覧 -->
      <aside class="chat-sidebar">
        <div class="chat-sidebar__header">
          <h3>LINEコンタクト</h3>
          <select v-model="statusFilter" class="form-select" style="font-size:12px;padding:4px 8px" @change="loadContacts">
            <option value="">全て</option>
            <option value="open">未対応</option>
            <option value="resolved">対応済み</option>
          </select>
        </div>
        <div class="contact-list">
          <div
            v-for="contact in contacts"
            :key="contact.line_user_id"
            class="contact-item"
            :class="{ active: selectedContact?.line_user_id === contact.line_user_id }"
            @click="selectContact(contact)"
          >
            <div class="contact-avatar">LINE</div>
            <div class="contact-info">
              <div class="contact-name">{{ contact.household?.name || contact.line_user_id }}</div>
              <div class="contact-last-msg">{{ contact.last_message }}</div>
            </div>
            <div class="contact-meta">
              <div class="contact-time">{{ formatTime(contact.last_message_at) }}</div>
              <span v-if="contact.unread_count > 0" class="unread-badge">{{ contact.unread_count }}</span>
              <span :class="`status-dot status-dot--${contact.status}`"></span>
            </div>
          </div>
          <div v-if="!contacts.length" class="empty-state" style="padding:40px 16px">
            <p style="font-size:13px">コンタクトがありません</p>
          </div>
        </div>
      </aside>

      <!-- 右ペイン：チャット -->
      <main class="chat-main">
        <div v-if="!selectedContact" class="chat-placeholder">
          <div class="empty-icon">💬</div>
          <h3>コンタクトを選択してください</h3>
          <p>左のリストからコンタクトを選択するとチャットが表示されます</p>
        </div>

        <template v-else>
          <div class="chat-header">
            <div class="chat-header__info">
              <div class="contact-avatar contact-avatar--sm">LINE</div>
              <div>
                <div class="chat-header__name">{{ selectedContact.household?.name || selectedContact.line_user_id }}</div>
                <div class="chat-header__status">
                  <span :class="`badge badge--${selectedContact.status === 'open' ? 'warning' : 'success'}`">
                    {{ selectedContact.status === 'open' ? '未対応' : '対応済み' }}
                  </span>
                </div>
              </div>
            </div>
            <div class="chat-header__actions">
              <button class="btn btn--secondary btn--sm" @click="showLinkModal = true">🔗 世帯に紐付ける</button>
              <button
                v-if="selectedContact.status === 'open'"
                class="btn btn--primary btn--sm"
                @click="resolveContact"
              >✅ 対応済みにする</button>
            </div>
          </div>

          <div class="chat-messages" ref="messagesEl">
            <div
              v-for="msg in messages"
              :key="msg.id"
              class="message-wrap"
              :class="msg.direction === 'outbound' ? 'message-wrap--out' : 'message-wrap--in'"
            >
              <div class="message-bubble" :class="msg.direction === 'outbound' ? 'bubble--out' : 'bubble--in'">
                {{ msg.message }}
              </div>
              <div class="message-time">{{ formatTime(msg.created_at) }}</div>
            </div>
          </div>

          <div class="chat-input-area">
            <div class="template-row">
              <select class="form-select" style="font-size:12px;padding:4px 8px" @change="applyTemplate($event)">
                <option value="">定型文を選択</option>
                <option v-for="t in templates" :key="t.id" :value="t.text">{{ t.label }}</option>
              </select>
            </div>
            <div class="chat-input-row">
              <textarea
                v-model="messageText"
                class="form-textarea chat-textarea"
                placeholder="メッセージを入力..."
                rows="3"
                @keydown.enter.ctrl="sendMessage"
              ></textarea>
              <button class="btn btn--primary send-btn" @click="sendMessage" :disabled="!messageText.trim()">
                送信
              </button>
            </div>
            <div class="chat-hint">Ctrl + Enter で送信</div>
          </div>
        </template>
      </main>
    </div>

    <!-- 世帯紐付けモーダル -->
    <div v-if="showLinkModal" class="modal-overlay" @click.self="showLinkModal = false">
      <div class="modal">
        <div class="modal__header">
          <h2>世帯に紐付ける</h2>
          <button class="close-btn" @click="showLinkModal = false">✕</button>
        </div>
        <div class="modal__body">
          <div class="form-group">
            <label class="form-label">世帯ID</label>
            <input v-model="linkHouseholdId" class="form-input" type="number" placeholder="世帯IDを入力" />
          </div>
        </div>
        <div class="modal__footer">
          <button class="btn btn--secondary" @click="showLinkModal = false">キャンセル</button>
          <button class="btn btn--primary" @click="linkHousehold">紐付ける</button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, onMounted, nextTick } from 'vue'
import AppLayout from '@/components/layout/AppLayout.vue'
import api from '@/api/client'
import { useToastStore } from '@/stores/toast'
import dayjs from 'dayjs'

const toastStore = useToastStore()
const contacts = ref<any[]>([])
const messages = ref<any[]>([])
const selectedContact = ref<any>(null)
const statusFilter = ref('')
const messageText = ref('')
const messagesEl = ref<HTMLElement | null>(null)
const showLinkModal = ref(false)
const linkHouseholdId = ref('')

const templates = [
  { id: 1, label: 'ご連絡ありがとうございます', text: 'ご連絡いただきありがとうございます。担当者より改めてご連絡いたします。' },
  { id: 2, label: '欠席承りました', text: 'ご欠席の連絡を承りました。振替授業をご希望の場合はお知らせください。' },
  { id: 3, label: '体験授業ご案内', text: '体験授業のご案内をお送りします。ご都合のよい日時をお知らせください。' },
  { id: 4, label: '入塾手続きのご案内', text: '入塾手続きについてご案内いたします。必要書類をご準備の上、お気軽にご来校ください。' },
]

async function loadContacts() {
  try {
    const res = await api.get('/line-chat/contacts', { params: { status: statusFilter.value } })
    contacts.value = res.data.data
  } catch {}
}

async function selectContact(contact: any) {
  selectedContact.value = contact
  messages.value = []
  try {
    const res = await api.get(`/line-chat/messages/${encodeURIComponent(contact.line_user_id)}`)
    messages.value = res.data.data
    await nextTick()
    if (messagesEl.value) messagesEl.value.scrollTop = messagesEl.value.scrollHeight
    // 未読カウントをリセット
    contact.unread_count = 0
  } catch {}
}

async function sendMessage() {
  if (!messageText.value.trim() || !selectedContact.value) return
  try {
    const res = await api.post('/line-chat/send', {
      line_user_id: selectedContact.value.line_user_id,
      household_id: selectedContact.value.household_id,
      message: messageText.value,
    })
    messages.value.push(res.data)
    messageText.value = ''
    await nextTick()
    if (messagesEl.value) messagesEl.value.scrollTop = messagesEl.value.scrollHeight
  } catch { toastStore.show('送信に失敗しました', 'error') }
}

async function resolveContact() {
  if (!selectedContact.value) return
  try {
    await api.post(`/line-chat/resolve/${encodeURIComponent(selectedContact.value.line_user_id)}`)
    selectedContact.value.status = 'resolved'
    toastStore.show('対応済みにしました')
    loadContacts()
  } catch {}
}

async function linkHousehold() {
  if (!selectedContact.value || !linkHouseholdId.value) return
  try {
    await api.post(`/line-chat/link/${encodeURIComponent(selectedContact.value.line_user_id)}`, {
      household_id: linkHouseholdId.value,
    })
    toastStore.show('世帯に紐付けました')
    showLinkModal.value = false
    loadContacts()
  } catch { toastStore.show('紐付けに失敗しました', 'error') }
}

function applyTemplate(e: Event) {
  const val = (e.target as HTMLSelectElement).value
  if (val) messageText.value = val;
  (e.target as HTMLSelectElement).value = ''
}

function formatTime(d: string) { return dayjs(d).format('M/D HH:mm') }

onMounted(loadContacts)
</script>

<style lang="scss" scoped>
@use '@/styles/variables' as *;

.line-chat-page {
  display: grid;
  grid-template-columns: 300px 1fr;
  gap: 0;
  height: calc(100vh - #{$header-height} - 48px);
  background: $color-surface;
  border-radius: $border-radius-card;
  border: 1px solid $color-border;
  box-shadow: $shadow-card;
  overflow: hidden;
}

.chat-sidebar {
  border-right: 1px solid $color-border;
  display: flex;
  flex-direction: column;
  overflow: hidden;

  &__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 16px;
    border-bottom: 1px solid $color-border;
    background: $color-background;
    font-weight: 600;
    font-size: 14px;
    flex-shrink: 0;
  }
}

.contact-list { flex: 1; overflow-y: auto; }

.contact-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  cursor: pointer;
  border-bottom: 1px solid rgba($color-border, 0.6);
  transition: background 0.15s;

  &:hover { background: rgba($color-primary, 0.04); }
  &.active { background: rgba($color-primary, 0.08); }
}

.contact-avatar {
  width: 40px; height: 40px;
  background: #06C755; color: white;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 11px; font-weight: 700; flex-shrink: 0;

  &--sm { width: 32px; height: 32px; font-size: 10px; }
}

.contact-info { flex: 1; min-width: 0; }
.contact-name { font-size: 13px; font-weight: 600; margin-bottom: 2px; }
.contact-last-msg { font-size: 12px; color: $color-text-secondary; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.contact-meta { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; }
.contact-time { font-size: 11px; color: $color-text-secondary; }
.unread-badge { background: #06C755; color: white; border-radius: 10px; padding: 1px 6px; font-size: 11px; font-weight: 700; }
.status-dot { width: 8px; height: 8px; border-radius: 50%;
  &--open { background: $color-warning; } &--resolved { background: $color-primary; }
}

.chat-main { display: flex; flex-direction: column; overflow: hidden; }

.chat-placeholder { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: $color-text-secondary; }

.chat-header {
  display: flex; align-items: center; justify-content: space-between;
  padding: 12px 20px; border-bottom: 1px solid $color-border;
  background: $color-surface; flex-shrink: 0;

  &__info { display: flex; align-items: center; gap: 10px; }
  &__name { font-size: 15px; font-weight: 600; }
  &__status { margin-top: 2px; }
  &__actions { display: flex; gap: 8px; }
}

.chat-messages {
  flex: 1; overflow-y: auto; padding: 20px;
  display: flex; flex-direction: column; gap: 12px;
  background: $color-background;
}

.message-wrap {
  display: flex; flex-direction: column;
  &--in { align-items: flex-start; }
  &--out { align-items: flex-end; }
}

.message-bubble {
  max-width: 70%; padding: 10px 14px; border-radius: 18px; font-size: 14px; line-height: 1.6; word-break: break-word;
  &--in { background: $color-surface; border: 1px solid $color-border; color: $color-text-primary; border-bottom-left-radius: 4px; }
  &--out { background: #06C755; color: white; border-bottom-right-radius: 4px; }
}

.message-time { font-size: 11px; color: $color-text-secondary; margin-top: 2px; }

.chat-input-area { padding: 12px 16px; border-top: 1px solid $color-border; background: $color-surface; flex-shrink: 0; }
.template-row { margin-bottom: 8px; }
.chat-input-row { display: flex; gap: 8px; align-items: flex-end; }
.chat-textarea { flex: 1; resize: none; font-size: 14px; }
.send-btn { flex-shrink: 0; height: fit-content; align-self: flex-end; }
.chat-hint { font-size: 11px; color: $color-text-secondary; margin-top: 4px; text-align: right; }
</style>