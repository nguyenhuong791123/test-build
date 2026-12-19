import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import LoginView from '@/views/LoginView.vue'
import DashboardView from '@/views/DashboardView.vue'
import HouseholdsView from '@/views/HouseholdsView.vue'
import HouseholdDetailView from '@/views/HouseholdDetailView.vue'
import LeadsView from '@/views/LeadsView.vue'
import TrialsView from '@/views/TrialsView.vue'
import AttendanceView from '@/views/AttendanceView.vue'
import ChurnView from '@/views/ChurnView.vue'
import KnowledgeView from '@/views/KnowledgeView.vue'
import LineChatView from '@/views/LineChatView.vue'
import SettingsView from '@/views/SettingsView.vue'

const routes = [
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: { requiresAuth: false },
  },
  {
    path: '/',
    redirect: '/dashboard',
  },
  {
    path: '/dashboard',
    name: 'dashboard',
    component: DashboardView,
    meta: { requiresAuth: true },
  },
  {
    path: '/households',
    name: 'householdsFILE: fe/src/router/index.ts