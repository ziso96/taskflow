<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Project } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const props = defineProps<{ project?: Project | null }>();
const open = defineModel<boolean>('open', { required: true });

const colors = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#ec4899', '#8b5cf6', '#64748b'];

const form = useForm({ name: '', description: '', color: colors[0] });

watch(open, (isOpen) => {
    if (!isOpen) return;
    form.clearErrors();
    form.name = props.project?.name ?? '';
    form.description = props.project?.description ?? '';
    form.color = props.project?.color ?? colors[0];
});

function submit() {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (props.project) form.put(route('projects.update', { project: props.project.id }), options);
    else form.post(route('projects.store'), options);
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <form class="space-y-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ project ? 'Edit project' : 'New project' }}</DialogTitle>
                    <DialogDescription>Projects group tasks on one board. You can invite people later.</DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="project-name">Name</Label>
                    <Input id="project-name" v-model="form.name" required maxlength="100" autofocus />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="project-description">Description</Label>
                    <textarea
                        id="project-description"
                        v-model="form.description"
                        rows="3"
                        class="rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    />
                    <InputError :message="form.errors.description" />
                </div>
                <fieldset class="grid gap-2">
                    <legend class="mb-2 text-sm font-medium">Colour</legend>
                    <div class="flex flex-wrap gap-2">
                        <label v-for="c in colors" :key="c" class="cursor-pointer">
                            <input v-model="form.color" type="radio" name="color" :value="c" class="peer sr-only" />
                            <span
                                class="block h-7 w-7 rounded-full ring-offset-2 ring-offset-background peer-checked:ring-2 peer-checked:ring-foreground peer-focus-visible:ring-2 peer-focus-visible:ring-ring"
                                :style="{ background: c }"
                                :title="c"
                            />
                        </label>
                    </div>
                    <InputError :message="form.errors.color" />
                </fieldset>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="open = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">{{ project ? 'Save' : 'Create project' }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
