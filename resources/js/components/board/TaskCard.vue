<script setup lang="ts">
import { formatDue, initials, isOverdue, priorityClass } from '@/lib/tasks';
import type { Task } from '@/types';
import { CalendarDays } from 'lucide-vue-next';

defineProps<{ task: Task; dragging?: boolean }>();
defineEmits<{ open: [] }>();
</script>

<template>
    <article
        class="cursor-grab rounded-lg border bg-background p-3 shadow-sm transition hover:border-foreground/20 hover:shadow active:cursor-grabbing"
        :class="{ 'opacity-40': dragging }"
        tabindex="0"
        :aria-label="`${task.title}. Press Enter to edit.`"
        @click="$emit('open')"
        @keydown.enter.prevent="$emit('open')"
    >
        <p class="text-sm font-medium leading-snug">{{ task.title }}</p>
        <div class="mt-3 flex items-center gap-2 text-xs">
            <span class="rounded px-1.5 py-0.5 capitalize" :class="priorityClass[task.priority]">{{ task.priority }}</span>
            <span
                v-if="task.due_date"
                class="flex items-center gap-1"
                :class="isOverdue(task) ? 'font-medium text-rose-600' : 'text-muted-foreground'"
                :title="isOverdue(task) ? 'Overdue' : 'Due date'"
            >
                <CalendarDays class="h-3.5 w-3.5" />{{ formatDue(task.due_date) }}
            </span>
            <span
                v-if="task.assignee"
                class="ml-auto grid h-6 w-6 place-items-center rounded-full bg-primary/10 text-[10px] font-semibold"
                :title="task.assignee.name"
            >
                {{ initials(task.assignee.name) }}
            </span>
        </div>
    </article>
</template>
