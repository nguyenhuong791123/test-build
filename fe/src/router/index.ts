import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      name: 'Login',
      component: () => import('@/views/LoginView.vue'),
      meta: { requiresAuth: false },
    },
    {
      path: '/',
      component: () => import('@/layouts/MainLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          redirect: '/dashboard',
        },
        {
          path: 'dashboard',
          name: 'Dashboard',
          component: () => import('@/views/DashboardView.vue'),
        },
        {
          path: 'households',
          name: 'Households',
          component: () => import('@/views/HouseholdsView.vue'),
        },
        {
          path: 'households/:id',
          name: 'HouseholdDetail',
          component: () => import('@/views/HouseholdDetailView.vue'),
        },
        {
          path: 'leads',
          name: 'Leads',
          component: () => import('@/views/LeadsView.vue'),
        },
        {
          path: 'trials',
          name: 'Trials',
          component: () => import('@/views/TrialsView.vue'),
        },
        {
          path: 'attendance',
          name: 'Attendance',
          component: () => import('@/views/AttendanceView.vue'),
        },
        {
          path: 'churn',
          name: 'Churn',
          component: () => import('@/views/ChurnView.vue'),
        },
        {
          path: 'knowledge',
          name: 'Knowledge',
          component: () => import('@/views/KnowledgeView.vue'),
        },
        {
          path: 'line-chat',
          name: 'LineChat',
          component: () => import('@/views/LineChatView.vue'),
        },
        {
          path: 'settings',
          name: 'Settings',
          component: () => import('@/views/SettingsView.vue'),
        },
      ],
    },
  ],
})

router.beforeEach((to, _from, next) => {
  const authStore = useAuthStore()
  const requiresAuth = to.meta.requiresAuth !== false

  if (requiresAuth && !authStore.isAuthenticated) {
    next('/login')
  } else if (to.path === '/login' && authStore.isAuthenticated) {
    next('/dashboard')
  } else {
    next()
  }
})

export default router