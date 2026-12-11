<script setup lang="ts">
import ProjectDialog from '@/components/board/ProjectDialog.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type Project } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Plus, Users } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{ projects: Project[] }>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Projects', href: route('projects.index') }];
const creating = ref(false);

const percent = (p: Project) => (p.tasks_count ? Math.round(((p.done_count ?? 0) / p.tasks_count) * 100) : 0);
</script>

<template>
    <Head title="Projects" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-semibold">Projects</h1>
                    <p class="text-sm text-muted-foreground">Boards you own or were invited to.</p>
                </div>
                <Button @click="creating = true"><Plus /> New project</Button>
            </div>

            <div v-if="projects.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <Link
                    v-for="p in projects"
                    :key="p.id"
                    :href="route('projects.show', { project: p.id })"
                    class="group flex flex-col rounded-xl border p-5 transition hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="mb-3 h-1.5 w-12 rounded-full" :style="{ background: p.color }" />
                    <h2 class="font-semibold group-hover:underline">{{ p.name }}</h2>
                    <p class="mt-1 line-clamp-2 flex-1 text-sm text-muted-foreground">{{ p.description || 'No description' }}</p>
                    <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-muted">
                        <div class="h-full rounded-full" :style="{ width: percent(p) + '%', background: p.color }" />
                    </div>
                    <div class="mt-3 flex items-center justify-between text-xs text-muted-foreground">
                        <span>{{ p.done_count }}/{{ p.tasks_count }} tasks done · {{ percent(p) }}%</span>
                        <span class="flex items-center gap-1"><Users class="h-3.5 w-3.5" /> {{ p.members_count }}</span>
                    </div>
                </Link>
            </div>

            <div v-else class="rounded-xl border border-dashed p-12 text-center">
                <p class="font-medium">No projects yet</p>
                <p class="mt-1 text-sm text-muted-foreground">Create your first board to start tracking tasks.</p>
                <Button class="mt-4" @click="creating = true"><Plus /> New project</Button>
            </div>
        </div>

        <ProjectDialog v-model:open="creating" />
    </AppLayout>
</template>
