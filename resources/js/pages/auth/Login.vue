<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{
    status?: string;
    canResetPassword: boolean;
    demo?: { email: string; password: string } | null;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const loginAsDemo = () => {
    if (!props.demo) return;
    form.email = props.demo.email;
    form.password = props.demo.password;
    submit();
};

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <AuthBase title="Log in to your account" description="Enter your email and password below to log in">
        <Head title="Log in" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
                    <Input
                        id="email"
                        type="email"
                        required
                        autofocus
                        tabindex="1"
                        autocomplete="email"
                        v-model="form.email"
                        placeholder="email@example.com"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password">Password</Label>
                        <TextLink v-if="canResetPassword" :href="route('password.request')" class="text-sm" :tabindex="5">
                            Forgot password?
                        </TextLink>
                    </div>
                    <Input
                        id="password"
                        type="password"
                        required
                        tabindex="2"
                        autocomplete="current-password"
                        v-model="form.password"
                        placeholder="Password"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="flex items-center justify-between" tabindex="3">
                    <Label for="remember" class="flex items-center space-x-3">
                        <Checkbox id="remember" v-model:checked="form.remember" tabindex="4" />
                        <span>Remember me</span>
                    </Label>
                </div>

                <Button type="submit" class="mt-4 w-full" tabindex="4" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Log in
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Don't have an account?
                <TextLink :href="route('register')" :tabindex="5">Sign up</TextLink>
            </div>
        </form>

        <section v-if="demo" class="rounded-lg border border-dashed border-primary/40 bg-primary/5 p-4 text-sm" aria-label="Demo account">
            <div class="mb-2 flex items-baseline justify-between gap-2">
                <span class="font-semibold">Demo account</span>
                <span class="text-xs text-muted-foreground">to try it out</span>
            </div>
            <dl class="mb-3 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
                <dt class="text-muted-foreground">Email</dt>
                <dd>
                    <code class="select-all rounded bg-muted px-1.5 py-0.5 font-mono text-xs">{{ demo.email }}</code>
                </dd>
                <dt class="text-muted-foreground">Password</dt>
                <dd>
                    <code class="select-all rounded bg-muted px-1.5 py-0.5 font-mono text-xs">{{ demo.password }}</code>
                </dd>
            </dl>
            <Button type="button" variant="outline" class="w-full" :disabled="form.processing" @click="loginAsDemo">Log in as demo user</Button>
        </section>
    </AuthBase>
</template>
