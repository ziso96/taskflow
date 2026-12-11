<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CalendarClock, GripVertical, ShieldCheck, Users } from 'lucide-vue-next';

const page = usePage<SharedData>();

const features = [
    {
        icon: GripVertical,
        title: 'Drag-and-drop board',
        text: 'Move cards between To do, In progress, Review and Done. The order is saved instantly.',
    },
    { icon: Users, title: 'Shared projects', text: 'Invite teammates by e-mail. Owners manage members; members work on the board.' },
    { icon: CalendarClock, title: 'Due dates and focus', text: 'Overdue work stands out, and the dashboard lists what is assigned to you.' },
    { icon: ShieldCheck, title: 'Policies and tests', text: 'Every action is authorised server-side and covered by feature tests.' },
];
</script>

<template>
    <Head title="Welcome" />
    <div class="min-h-screen bg-background text-foreground">
        <header class="mx-auto flex max-w-5xl items-center justify-between px-6 py-5">
            <span class="flex items-center gap-2 font-semibold"><AppLogoIcon class="size-6 fill-current" /> TaskFlow</span>
            <nav class="flex gap-2 text-sm">
                <Link v-if="page.props.auth.user" :href="route('dashboard')" class="rounded-md border px-4 py-2 hover:bg-muted">Dashboard</Link>
                <template v-else>
                    <Link :href="route('login')" class="rounded-md px-4 py-2 hover:bg-muted">Log in</Link>
                    <Link :href="route('register')" class="rounded-md bg-primary px-4 py-2 text-primary-foreground hover:bg-primary/90">Sign up</Link>
                </template>
            </nav>
        </header>

        <main class="mx-auto max-w-5xl px-6 pb-20 pt-12 text-center">
            <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">Plan, track and ship work as a team.</h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-muted-foreground">
                TaskFlow is a Kanban project manager built with Laravel 12, Inertia and Vue 3 + TypeScript.
            </p>
            <div class="mt-8 flex justify-center gap-3">
                <Link
                    :href="route(page.props.auth.user ? 'projects.index' : 'register')"
                    class="rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                >
                    {{ page.props.auth.user ? 'Open your projects' : 'Get started free' }}
                </Link>
                <a
                    href="https://github.com/ziso96/taskflow"
                    target="_blank"
                    rel="noopener"
                    class="rounded-md border px-5 py-2.5 text-sm font-medium hover:bg-muted"
                >
                    View source
                </a>
            </div>

            <div class="mt-16 grid gap-4 text-left sm:grid-cols-2">
                <div v-for="f in features" :key="f.title" class="rounded-xl border p-6">
                    <component :is="f.icon" class="h-5 w-5 text-primary" />
                    <h2 class="mt-3 font-semibold">{{ f.title }}</h2>
                    <p class="mt-1 text-sm text-muted-foreground">{{ f.text }}</p>
                </div>
            </div>
        </main>
    </div>
</template>
