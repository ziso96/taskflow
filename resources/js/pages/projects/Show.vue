<script setup lang="ts">
import MembersDialog from '@/components/board/MembersDialog.vue';
import ProjectDialog from '@/components/board/ProjectDialog.vue';
import TaskCard from '@/components/board/TaskCard.vue';
import TaskDialog from '@/components/board/TaskDialog.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { isOverdue } from '@/lib/tasks';
import type { BreadcrumbItem, Member, Option, Project, SharedData, Task, TaskPriority, TaskStatus } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2, Users } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    project: Project;
    members: Member[];
    tasks: Task[];
    statuses: Option<TaskStatus>[];
    priorities: Option<TaskPriority>[];
    can: { delete: boolean; manageMembers: boolean };
}>();

const page = usePage<SharedData>();
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Projects', href: route('projects.index') },
    { title: props.project.name, href: route('projects.show', { project: props.project.id }) },
]);

// Local copy of the tasks so drag and drop can update the board instantly (optimistic UI).
const board = ref<Task[]>([]);
watch(
    () => props.tasks,
    (tasks) => (board.value = tasks.map((t) => ({ ...t }))),
    { immediate: true },
);

// ---- Filters ----
const query = ref('');
const assignee = ref<'all' | 'me' | 'none' | number>('all');
const priority = ref<'all' | TaskPriority>('all');
const overdueOnly = ref(false);
const filtering = computed(() => query.value !== '' || assignee.value !== 'all' || priority.value !== 'all' || overdueOnly.value);

function visible(t: Task): boolean {
    const q = query.value.trim().toLowerCase();
    if (q && !`${t.title} ${t.description ?? ''}`.toLowerCase().includes(q)) return false;
    if (assignee.value === 'me' && t.assignee_id !== page.props.auth.user.id) return false;
    if (assignee.value === 'none' && t.assignee_id !== null) return false;
    if (typeof assignee.value === 'number' && t.assignee_id !== assignee.value) return false;
    if (priority.value !== 'all' && t.priority !== priority.value) return false;
    if (overdueOnly.value && !isOverdue(t)) return false;
    return true;
}

const columnTasks = (status: TaskStatus) => board.value.filter((t) => t.status === status).sort((a, b) => a.position - b.position);

const columns = computed(() =>
    props.statuses.map((s) => {
        const all = columnTasks(s.value);
        return { ...s, total: all.length, tasks: all.filter(visible) };
    }),
);

const progress = computed(() => {
    const done = board.value.filter((t) => t.status === 'done').length;
    return board.value.length ? Math.round((done / board.value.length) * 100) : 0;
});

// ---- Drag and drop ----
const draggingId = ref<number | null>(null);
// Where the card would land: column + the id of the card it goes before (null = end of column).
const dropAt = ref<{ status: TaskStatus; beforeId: number | null } | null>(null);

function onDragStart(e: DragEvent, task: Task) {
    draggingId.value = task.id;
    e.dataTransfer?.setData('text/plain', String(task.id));
    if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
}

function onDragOver(e: DragEvent, status: TaskStatus) {
    if (draggingId.value === null) return;
    e.preventDefault();
    const list = e.currentTarget as HTMLElement;
    const cards = [...list.querySelectorAll<HTMLElement>('[data-task-id]')].filter((el) => Number(el.dataset.taskId) !== draggingId.value);
    const next = cards.find((el) => {
        const r = el.getBoundingClientRect();
        return e.clientY < r.top + r.height / 2;
    });
    dropAt.value = { status, beforeId: next ? Number(next.dataset.taskId) : null };
}

function onDragEnd() {
    draggingId.value = null;
    dropAt.value = null;
}

function onDrop() {
    const id = draggingId.value;
    const target = dropAt.value;
    onDragEnd();
    if (id === null || !target) return;

    const task = board.value.find((t) => t.id === id)!;
    const from = task.status;
    const column = columnTasks(target.status).filter((t) => t.id !== id);
    let position = target.beforeId === null ? column.length : column.findIndex((t) => t.id === target.beforeId);
    if (position < 0) position = column.length;

    if (from === target.status && columnTasks(from).findIndex((t) => t.id === id) === position) return; // dropped in place

    // Optimistic update: renumber both columns locally, then tell the server.
    column.splice(position, 0, task);
    task.status = target.status;
    column.forEach((t, i) => (t.position = i));
    if (from !== target.status) columnTasks(from).forEach((t, i) => (t.position = i));

    router.patch(
        route('tasks.move', { task: id }),
        { status: target.status, position },
        { preserveScroll: true, preserveState: true, only: ['tasks'], onError: () => router.reload({ only: ['tasks'] }) },
    );
}

// ---- Dialogs ----
const taskDialog = ref(false);
const editing = ref<Task | null>(null);
const newStatus = ref<TaskStatus>('todo');
const membersDialog = ref(false);
const projectDialog = ref(false);

function openTask(task: Task | null, status: TaskStatus = 'todo') {
    editing.value = task;
    newStatus.value = status;
    taskDialog.value = true;
}

function deleteProject() {
    if (confirm(`Delete "${props.project.name}" and all of its tasks? This cannot be undone.`)) {
        router.delete(route('projects.destroy', { project: props.project.id }));
    }
}

const dot: Record<TaskStatus, string> = { todo: 'bg-slate-400', in_progress: 'bg-sky-500', review: 'bg-amber-500', done: 'bg-emerald-500' };
const field = 'h-9 rounded-md border border-input bg-background px-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head :title="project.name" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
            <!-- Header -->
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="flex items-center gap-2 text-xl font-semibold">
                        <span class="h-3 w-3 rounded-full" :style="{ background: project.color }" />{{ project.name }}
                    </h1>
                    <p v-if="project.description" class="mt-1 max-w-2xl text-sm text-muted-foreground">{{ project.description }}</p>
                    <div class="mt-3 flex items-center gap-3 text-xs text-muted-foreground">
                        <div class="h-1.5 w-40 overflow-hidden rounded-full bg-muted">
                            <div class="h-full rounded-full transition-all" :style="{ width: progress + '%', background: project.color }" />
                        </div>
                        {{ progress }}% done · {{ board.length }} tasks
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button variant="outline" @click="membersDialog = true"><Users /> {{ members.length }} members</Button>
                    <Button variant="outline" size="icon" aria-label="Edit project" @click="projectDialog = true"><Pencil /></Button>
                    <Button v-if="can.delete" variant="outline" size="icon" aria-label="Delete project" @click="deleteProject"><Trash2 /></Button>
                    <Button @click="openTask(null)"><Plus /> Add task</Button>
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-2">
                <label class="relative">
                    <Search class="pointer-events-none absolute left-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                    <input v-model="query" type="search" placeholder="Search tasks…" aria-label="Search tasks" :class="[field, 'w-56 pl-8']" />
                </label>
                <select v-model="assignee" aria-label="Filter by assignee" :class="field">
                    <option value="all">Everyone</option>
                    <option value="me">Assigned to me</option>
                    <option value="none">Unassigned</option>
                    <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                </select>
                <select v-model="priority" aria-label="Filter by priority" :class="field">
                    <option value="all">Any priority</option>
                    <option v-for="p in priorities" :key="p.value" :value="p.value">{{ p.label }}</option>
                </select>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="overdueOnly" type="checkbox" class="rounded border-input" /> Overdue only
                </label>
                <Button
                    v-if="filtering"
                    variant="ghost"
                    size="sm"
                    @click="((query = ''), (assignee = 'all'), (priority = 'all'), (overdueOnly = false))"
                >
                    Clear filters
                </Button>
            </div>

            <!-- Board -->
            <div class="grid min-w-0 flex-1 auto-cols-[minmax(220px,1fr)] grid-flow-col gap-4 overflow-x-auto pb-2">
                <section
                    v-for="col in columns"
                    :key="col.value"
                    class="flex min-h-64 flex-col rounded-xl bg-muted/50 p-3 transition-colors"
                    :class="{ 'bg-muted ring-2 ring-primary/30': dropAt?.status === col.value }"
                    :aria-label="col.label"
                >
                    <h2 class="mb-3 flex items-center gap-2 px-1 text-sm font-medium">
                        <span class="h-2 w-2 rounded-full" :class="dot[col.value]" />
                        {{ col.label }}
                        <span class="text-muted-foreground">{{ filtering ? `${col.tasks.length}/${col.total}` : col.total }}</span>
                        <button
                            type="button"
                            class="ml-auto rounded p-1 text-muted-foreground hover:bg-background hover:text-foreground"
                            :aria-label="`Add a task to ${col.label}`"
                            @click="openTask(null, col.value)"
                        >
                            <Plus class="h-4 w-4" />
                        </button>
                    </h2>

                    <div class="flex flex-1 flex-col gap-2" @dragover="onDragOver($event, col.value)" @drop.prevent="onDrop">
                        <template v-for="task in col.tasks" :key="task.id">
                            <div v-if="dropAt?.status === col.value && dropAt.beforeId === task.id" class="h-1 rounded-full bg-primary" />
                            <div :data-task-id="task.id" draggable="true" @dragstart="onDragStart($event, task)" @dragend="onDragEnd">
                                <TaskCard :task="task" :dragging="draggingId === task.id" @open="openTask(task)" />
                            </div>
                        </template>
                        <div v-if="dropAt?.status === col.value && dropAt.beforeId === null" class="h-1 rounded-full bg-primary" />
                        <p v-if="!col.tasks.length && draggingId === null" class="py-6 text-center text-xs text-muted-foreground">
                            {{ col.total ? 'No matching tasks' : 'Drop tasks here' }}
                        </p>
                    </div>
                </section>
            </div>
        </div>

        <TaskDialog
            v-model:open="taskDialog"
            :project-id="project.id"
            :task="editing"
            :default-status="newStatus"
            :members="members"
            :statuses="statuses"
            :priorities="priorities"
        />
        <MembersDialog
            v-model:open="membersDialog"
            :project-id="project.id"
            :owner-id="project.owner_id"
            :members="members"
            :can-manage="can.manageMembers"
        />
        <ProjectDialog v-model:open="projectDialog" :project="project" />
    </AppLayout>
</template>
