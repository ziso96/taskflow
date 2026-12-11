import type { Task, TaskPriority } from '@/types';

/** Tailwind classes for each priority badge. */
export const priorityClass: Record<TaskPriority, string> = {
    low: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    medium: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    high: 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
};

export function today(): string {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

export function isOverdue(task: Pick<Task, 'due_date' | 'status'>): boolean {
    return !!task.due_date && task.status !== 'done' && task.due_date < today();
}

/** "12 Mar" style date, or "Today" / "Tomorrow". */
export function formatDue(date: string): string {
    const t = today();
    const tomorrow = new Date(Date.now() + 86_400_000).toISOString().slice(0, 10);
    if (date === t) return 'Today';
    if (date === tomorrow) return 'Tomorrow';
    return new Date(date + 'T00:00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
}

export function initials(name: string): string {
    return name
        .split(/\s+/)
        .map((p) => p[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
}
