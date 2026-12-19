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
    name: 'households',
    component: HouseholdsView,
    meta: { requiresAuth: true },
  },
  {
    path: '/households/:id',
    name: 'household-detail',
    component: HouseholdDetailView,
    meta: { requiresAuth: true },
  },
  {
    path: '/leads',
    name: 'leads',
    component: LeadsView,
    meta: { requiresAuth: true },
  },
  {
    path: '/trials',
    name: 'trials',
    component: TrialsView,
    meta: { requiresAuth: true },
  },
  {
    path: '/attendance',
    name: 'attendance',
    component: AttendanceView,
    meta: { requiresAuth: true },
  },
  {
    path: '/churn',
    name: 'churn',
    component: ChurnView,
    meta: { requiresAuth: true },
  },
  {
    path: '/knowledge',
    name: 'knowledge',
    component: KnowledgeView,
    meta: { requiresAuth: true },
  },
  {
    path: '/line-chat',
    name: 'line-chat',
    component: LineChatView,
    meta: { requiresAuth: true },
  },
  {
    path: '/settings',
    name: 'settings',
    component: SettingsView,
    meta: { requiresAuth: true },
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to, _from, next) => {
  const authStore = useAuthStore()
  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    next('/login')
  } else if (to.path === '/login' && authStore.isAuthenticated) {
    next('/dashboard')
  } else {
    next()
  }
})

export default router
