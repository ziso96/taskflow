<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Member, Option, Task, TaskPriority, TaskStatus } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { watch } from 'vue';

const props = defineProps<{
    projectId: number;
    task: Task | null;
    defaultStatus: TaskStatus;
    members: Member[];
    statuses: Option<TaskStatus>[];
    priorities: Option<TaskPriority>[];
}>();
const open = defineModel<boolean>('open', { required: true });

const form = useForm({
    title: '',
    description: '',
    status: 'todo' as TaskStatus,
    priority: 'medium' as TaskPriority,
    due_date: '',
    assignee_id: null as number | null,
});

watch(open, (isOpen) => {
    if (!isOpen) return;
    const t = props.task;
    form.clearErrors();
    form.title = t?.title ?? '';
    form.description = t?.description ?? '';
    form.status = t?.status ?? props.defaultStatus;
    form.priority = t?.priority ?? 'medium';
    form.due_date = t?.due_date ?? '';
    form.assignee_id = t?.assignee_id ?? null;
});

function submit() {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false) };
    const data = form.transform((d) => ({ ...d, due_date: d.due_date || null }));
    if (props.task) data.put(route('tasks.update', { task: props.task.id }), options);
    else data.post(route('projects.tasks.store', { project: props.projectId }), options);
}

function remove() {
    if (!props.task || !confirm(`Delete "${props.task.title}"?`)) return;
    router.delete(route('tasks.destroy', { task: props.task.id }), { preserveScroll: true, onSuccess: () => (open.value = false) });
}

const field =
    'h-10 rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <form class="space-y-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ task ? 'Edit task' : 'New task' }}</DialogTitle>
                    <DialogDescription>Tip: drag cards between columns to change their status.</DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="task-title">Title</Label>
                    <Input id="task-title" v-model="form.title" required maxlength="200" autofocus />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid gap-2">
                    <Label for="task-description">Description</Label>
                    <textarea id="task-description" v-model="form.description" rows="4" :class="[field, 'h-auto py-2']" />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="task-status">Status</Label>
                        <select id="task-status" v-model="form.status" :class="field">
                            <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="task-priority">Priority</Label>
                        <select id="task-priority" v-model="form.priority" :class="field">
                            <option v-for="p in priorities" :key="p.value" :value="p.value">{{ p.label }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="task-assignee">Assignee</Label>
                        <select id="task-assignee" v-model="form.assignee_id" :class="field">
                            <option :value="null">Unassigned</option>
                            <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                        </select>
                        <InputError :message="form.errors.assignee_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="task-due">Due date</Label>
                        <input id="task-due" v-model="form.due_date" type="date" :class="field" />
                        <InputError :message="form.errors.due_date" />
                    </div>
                </div>

                <DialogFooter class="gap-2 sm:justify-between">
                    <Button v-if="task" type="button" variant="ghost" class="text-rose-600 hover:text-rose-700" @click="remove">
                        <Trash2 /> Delete
                    </Button>
                    <span v-else />
                    <div class="flex gap-2">
                        <Button type="button" variant="outline" @click="open = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">{{ task ? 'Save' : 'Add task' }}</Button>
                    </div>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
