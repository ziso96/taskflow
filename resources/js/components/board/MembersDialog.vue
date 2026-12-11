<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { initials } from '@/lib/tasks';
import type { Member } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';

const props = defineProps<{ projectId: number; ownerId: number; members: Member[]; canManage: boolean }>();
const open = defineModel<boolean>('open', { required: true });

const form = useForm({ email: '' });

function invite() {
    form.post(route('projects.members.store', { project: props.projectId }), { preserveScroll: true, onSuccess: () => form.reset() });
}

function remove(m: Member) {
    if (!confirm(`Remove ${m.name} from this project? Their tasks will become unassigned.`)) return;
    router.delete(route('projects.members.destroy', { project: props.projectId, user: m.id }), { preserveScroll: true });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Members</DialogTitle>
                <DialogDescription>Members can see the board and add, edit or move tasks.</DialogDescription>
            </DialogHeader>

            <ul class="divide-y rounded-md border">
                <li v-for="m in members" :key="m.id" class="flex items-center gap-3 px-3 py-2">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-primary/10 text-xs font-semibold">{{ initials(m.name) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium">{{ m.name }}</span>
                        <span class="block truncate text-xs text-muted-foreground">{{ m.email }}</span>
                    </span>
                    <span v-if="m.id === ownerId" class="text-xs text-muted-foreground">Owner</span>
                    <Button v-else-if="canManage" variant="ghost" size="icon" :aria-label="`Remove ${m.name}`" @click="remove(m)"><X /></Button>
                </li>
            </ul>

            <form v-if="canManage" class="space-y-2" @submit.prevent="invite">
                <div class="flex gap-2">
                    <Input v-model="form.email" type="email" placeholder="colleague@example.com" aria-label="E-mail of the person to add" required />
                    <Button type="submit" :disabled="form.processing">Add</Button>
                </div>
                <InputError :message="form.errors.email" />
                <p class="text-xs text-muted-foreground">The person needs a TaskFlow account first.</p>
            </form>
        </DialogContent>
    </Dialog>
</template>
