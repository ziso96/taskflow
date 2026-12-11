import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData {
    [key: string]: unknown;
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash: { success: string | null };
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;

export type TaskStatus = 'todo' | 'in_progress' | 'review' | 'done';
export type TaskPriority = 'low' | 'medium' | 'high';

export interface Option<T extends string = string> {
    value: T;
    label: string;
}

export interface Member {
    id: number;
    name: string;
    email?: string;
}

export interface Project {
    id: number;
    name: string;
    description: string | null;
    color: string;
    owner_id: number;
    owner?: Member;
    members_count?: number;
    tasks_count?: number;
    done_count?: number;
}

export interface Task {
    id: number;
    project_id: number;
    assignee_id: number | null;
    assignee?: Member | null;
    project?: Pick<Project, 'id' | 'name' | 'color'>;
    title: string;
    description: string | null;
    status: TaskStatus;
    priority: TaskPriority;
    position: number;
    due_date: string | null;
}
