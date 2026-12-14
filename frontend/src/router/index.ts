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
        return { name: auth.isAuthenticated ? 'dashboard' : 'login' };
    }

    if (to.meta.guestOnly && auth.isAuthenticated) {
        return { name: 'dashboard' };
    }

    return true;
});

export default router;
