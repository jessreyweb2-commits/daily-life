import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/modules/auth/stores/auth';

const router = createRouter({
    history: createWebHistory(),
    scrollBehavior: () => ({ top: 0 }),
    routes: [
        {
            path: '/login',
            name: 'login',
            component: () => import('@/modules/auth/views/LoginPage.vue'),
            meta: { guestOnly: true },
        },
        {
            path: '/register',
            name: 'register',
            component: () => import('@/modules/auth/views/RegisterPage.vue'),
            meta: { guestOnly: true },
        },
        {
            path: '/',
            component: () => import('@/shared/layouts/AppLayout.vue'),
            meta: { requiresAuth: true },
            children: [
                {
                    path: '',
                    name: 'dashboard',
                    component: () => import('@/modules/dashboard/views/DashboardPage.vue'),
                },
                {
                    path: 'planner/today',
                    name: 'daily-plan',
                    component: () => import('@/modules/planner/daily-plan/views/DailyPlanPage.vue'),
                },
                {
                    path: 'planner/tasks',
                    name: 'tasks',
                    component: () => import('@/modules/planner/tasks/views/TasksPage.vue'),
                },
                {
                    path: 'planner/deadlines',
                    name: 'deadlines',
                    component: () => import('@/modules/planner/tasks/views/DeadlinesPage.vue'),
                },
                {
                    path: 'planner/time-tracker',
                    name: 'time-tracker',
                    component: () => import('@/modules/planner/time-tracker/views/TimeTrackerPage.vue'),
                },
                {
                    path: 'time-tools',
                    name: 'time-tools',
                    redirect: { name: 'time-tools-alarms' },
                    children: [
                        {
                            path: 'alarms',
                            name: 'time-tools-alarms',
                            component: () => import('@/modules/time-tools/views/AlarmClockPage.vue'),
                        },
                        {
                            path: 'pomodoro',
                            name: 'time-tools-pomodoro',
                            component: () => import('@/modules/time-tools/views/PomodoroPage.vue'),
                        },
                        {
                            path: 'scheduler',
                            name: 'time-tools-scheduler',
                            component: () => import('@/modules/time-tools/views/SchedulerPage.vue'),
                        },
                    ],
                },
                {
                    path: 'motivation',
                    name: 'motivation',
                    redirect: { name: 'motivation-affirmations' },
                    children: [
                        {
                            path: 'affirmations',
                            name: 'motivation-affirmations',
                            component: () =>
                                import('@/modules/motivation/views/DailyAffirmationsPage.vue'),
                        },
                        {
                            path: 'dynamic',
                            name: 'motivation-dynamic',
                            component: () =>
                                import('@/modules/motivation/views/DynamicAffirmationsPage.vue'),
                        },
                        {
                            path: 'quotes',
                            name: 'motivation-quotes',
                            component: () =>
                                import('@/modules/motivation/views/DailyQuotesPage.vue'),
                        },
                    ],
                },
                {
                    path: 'finance',
                    name: 'finance',
                    redirect: { name: 'finance-income' },
                    children: [
                        {
                            path: 'income',
                            name: 'finance-income',
                            component: () =>
                                import('@/modules/finance/views/IncomeSourcesPage.vue'),
                        },
                        {
                            path: 'details',
                            name: 'finance-details',
                            component: () =>
                                import('@/modules/finance/views/IncomeDetailsPage.vue'),
                        },
                        {
                            path: 'projections',
                            name: 'finance-projections',
                            component: () =>
                                import('@/modules/finance/views/IncomeProjectionsPage.vue'),
                        },
                        {
                            path: 'expenses',
                            name: 'finance-expenses',
                            component: () =>
                                import('@/modules/finance/views/ExpenseTrackerPage.vue'),
                        },
                    ],
                },
                {
                    path: 'well-being',
                    name: 'wellbeing',
                    redirect: { name: 'wellbeing-mood' },
                    children: [
                        {
                            path: 'mood',
                            name: 'wellbeing-mood',
                            component: () =>
                                import('@/modules/wellbeing/views/MoodTrackerPage.vue'),
                        },
                        {
                            path: 'notes',
                            name: 'wellbeing-notes',
                            component: () =>
                                import('@/modules/wellbeing/views/MoodNotesPage.vue'),
                        },
                        {
                            path: 'questions',
                            name: 'wellbeing-questions',
                            component: () =>
                                import('@/modules/wellbeing/views/AdaptiveQuestionsPage.vue'),
                        },
                        {
                            path: 'check-ins',
                            name: 'wellbeing-checkins',
                            component: () =>
                                import('@/modules/wellbeing/views/CheckInsPage.vue'),
                        },
                    ],
                },
                {
                    path: 'calendar',
                    name: 'calendar',
                    component: () => import('@/modules/calendar/views/CalendarPage.vue'),
                },
                {
                    path: 'statistics',
                    name: 'statistics',
                    component: () => import('@/modules/reports/views/StatisticsPage.vue'),
                },
                {
                    path: 'settings',
                    name: 'settings',
                    component: () => import('@/modules/users/views/SettingsPage.vue'),
                },
                {
                    path: 'admin',
                    redirect: { name: 'admin-overview' },
                    meta: { requiresAdmin: true },
                    children: [
                        {
                            path: 'overview',
                            name: 'admin-overview',
                            component: () =>
                                import('@/modules/reports/views/AdminOverviewPage.vue'),
                        },
                        {
                            path: 'users',
                            name: 'admin-users',
                            component: () => import('@/modules/users/views/AdminUsersPage.vue'),
                        },
                        {
                            path: 'activity-reports',
                            name: 'admin-activity-reports',
                            component: () =>
                                import('@/modules/reports/views/AdminActivityReportsPage.vue'),
                        },
                        {
                            path: 'user-reports',
                            name: 'admin-user-reports',
                            component: () =>
                                import('@/modules/reports/views/AdminUserReportsPage.vue'),
                        },
                        {
                            path: 'audit-logs',
                            name: 'admin-audit-logs',
                            component: () =>
                                import('@/modules/reports/views/AdminAuditLogsPage.vue'),
                        },
                        {
                            path: 'settings',
                            name: 'admin-settings',
                            component: () =>
                                import('@/modules/users/views/AdminSettingsPage.vue'),
                        },
                    ],
                },
                {
                    path: 'onboarding',
                    name: 'onboarding',
                    component: () => import('@/modules/planner/onboarding/views/OnboardingPage.vue'),
                },
            ],
        },
        {
            path: '/:pathMatch(.*)*',
            name: 'not-found',
            component: () => import('@/shared/views/NotFoundPage.vue'),
        },
    ],
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (!auth.initialized) {
        await auth.fetchUser();
    }

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (auth.isAuthenticated && auth.needsOnboarding && to.name !== 'onboarding') {
        return { name: 'onboarding' };
    }

    if (to.name === 'onboarding' && !auth.needsOnboarding) {
        return {
            name: auth.isAuthenticated ? (auth.isAdmin ? 'admin-overview' : 'dashboard') : 'login',
        };
    }

    if (to.meta.guestOnly && auth.isAuthenticated) {
        return { name: auth.isAdmin ? 'admin-overview' : 'dashboard' };
    }

    if (to.meta.requiresAdmin && auth.isAuthenticated && !auth.isAdmin) {
        return { name: 'dashboard' };
    }

    if (to.name === 'dashboard' && auth.isAdmin) {
        return { name: 'admin-overview' };
    }

    return true;
});

export default router;
