<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDue, isOverdue, priorityClass } from '@/lib/tasks';
import { type BreadcrumbItem, type Project, type Task } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, CircleDot, FolderKanban } from 'lucide-vue-next';

defineProps<{
    stats: { projects: number; open: number; overdue: number; doneThisWeek: number };
    myTasks: Task[];
    projects: Project[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: route('dashboard') }];

const percent = (p: Project) => (p.tasks_count ? Math.round(((p.done_count ?? 0) / p.tasks_count) * 100) : 0);
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div
                    v-for="card in [
                        { label: 'Projects', value: stats.projects, icon: FolderKanban, tone: 'text-indigo-500' },
                        { label: 'Open tasks', value: stats.open, icon: CircleDot, tone: 'text-sky-500' },
                        { label: 'Overdue', value: stats.overdue, icon: AlertTriangle, tone: 'text-rose-500' },
                        { label: 'Done this week', value: stats.doneThisWeek, icon: CheckCircle2, tone: 'text-emerald-500' },
                    ]"
                    :key="card.label"
                    class="rounded-xl border p-5"
                >
                    <div class="flex items-center justify-between text-sm text-muted-foreground">
                        {{ card.label }}
                        <component :is="card.icon" class="h-4 w-4" :class="card.tone" />
                    </div>
                    <p class="mt-2 text-3xl font-semibold tabular-nums">{{ card.value }}</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-5">
                <section class="rounded-xl border lg:col-span-3">
                    <h2 class="border-b px-5 py-3 font-medium">My open tasks</h2>
                    <ul v-if="myTasks.length" class="divide-y">
                        <li v-for="task in myTasks" :key="task.id">
                            <Link
                                :href="route('projects.show', { project: task.project_id })"
                                class="flex items-center gap-3 px-5 py-3 hover:bg-muted/50"
                            >
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ background: task.project?.color }" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium">{{ task.title }}</span>
                                    <span class="text-xs text-muted-foreground">{{ task.project?.name }}</span>
                                </span>
                                <span class="rounded px-1.5 py-0.5 text-xs" :class="priorityClass[task.priority]">{{ task.priority }}</span>
                                <span
                                    v-if="task.due_date"
                                    class="w-20 text-right text-xs"
                                    :class="isOverdue(task) ? 'font-medium text-rose-600' : 'text-muted-foreground'"
                                >
                                    {{ formatDue(task.due_date) }}
                                </span>
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="px-5 py-10 text-center text-sm text-muted-foreground">Nothing assigned to you. 🎉</p>
                </section>

                <section class="rounded-xl border lg:col-span-2">
                    <h2 class="flex items-center justify-between border-b px-5 py-3 font-medium">
                        Projects
                        <Link :href="route('projects.index')" class="text-sm font-normal text-muted-foreground hover:text-foreground">View all</Link>
                    </h2>
                    <ul class="divide-y">
                        <li v-for="p in projects" :key="p.id">
                            <Link :href="route('projects.show', { project: p.id })" class="block px-5 py-3 hover:bg-muted/50">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="flex items-center gap-2 font-medium">
                                        <span class="h-2.5 w-2.5 rounded-full" :style="{ background: p.color }" />{{ p.name }}
                                    </span>
                                    <span class="text-xs text-muted-foreground">{{ p.done_count }}/{{ p.tasks_count }} done</span>
                                </div>
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted">
                                    <div class="h-full rounded-full transition-all" :style="{ width: percent(p) + '%', background: p.color }" />
                                </div>
                            </Link>
                        </li>
                    </ul>
                    <p v-if="!projects.length" class="px-5 py-10 text-center text-sm text-muted-foreground">
                        No projects yet. <Link :href="route('projects.index')" class="underline">Create one</Link>.
                    </p>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
