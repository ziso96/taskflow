<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();
</script>

<template>
    <!-- TaskFlow mark: three Kanban columns of different heights. -->
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" :class="className" v-bind="$attrs">
        <rect x="2" y="3" width="5.5" height="18" rx="1.6" />
        <rect x="9.25" y="3" width="5.5" height="12" rx="1.6" />
        <rect x="16.5" y="3" width="5.5" height="7" rx="1.6" />
    </svg>
</template>
