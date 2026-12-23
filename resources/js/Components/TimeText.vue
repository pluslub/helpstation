<script setup>
    import { computed } from 'vue'
    import { splitTime } from "@/Utils/formatTime.js"

    const props = defineProps({
        time: String
    });

    const parts = computed(() =>{
        return splitTime(props.time);
    });
</script>

<template>
    <span>
        <template v-if="parts">
            <span>{{ parts.h }}</span>
            <span class="text-[0.8em]">:{{ parts.m }}</span>
        </template>
    </span>
</template>
