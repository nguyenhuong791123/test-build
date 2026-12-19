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
                    <span class="step-label">Day0</span>
                    <span>{{ trial.day0_sent ? '✅' : '⬜' }}</span>
                  </div>
                  <div class="follow-step" :class="{ done: trial.day2_sent }">
                    <span class="step-label">Day2</span>
                    <span>{{ trial.day2_sent ? '✅' : '⬜' }}</span>
                  </div>
                  <div class="follow-step" :class="{ done: trial.day5_sent }">
                    <span class="step-label">Day5</span>
                    <span>{{ trial.day5_sent ? '✅' : '⬜' }}</span>
                  </div>
                </div>
              </td>
              <td>
                <div style="display:flex;gap:6px">
                  <button v-if="!trial.day0_sent" class="btn btn--sm btn--primary" @click="sendFollowUp(trial.id, 'day0')">Day0送信</button>
                  <button v-else-if="!trial.day2_sent" class="btn btn--sm btn--secondary" @click="sendFollowUp(trial.id, 'day2')">Day2送信</button>
                  <button v-else-if="!trial.day5_sent" class="btn btn--sm btn--secondary" @click="sendFollowUp(trial.id, 'day5')">Day5送信</button>
                  <span v-else class="badge badge--success">完了</span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <div v-if="!