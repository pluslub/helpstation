<script setup>
    import { ref, computed } from 'vue';
    import { XMarkIcon } from '@heroicons/vue/24/outline';

    const staffIds = defineModel({default: () => []});
    const props = defineProps({
        formStaff: Array,
        readonly: { type: Boolean, default: false},
    })

    const addStaffId = ref(null);
    let isSelectingStaffByKey = false;

    const selectedStaffs = computed(() => {
        return props.formStaff.filter((s) => staffIds.value.includes(s.id));
    });

    const unselectedStaffs = computed(() => {
        return props.formStaff.filter((s) => !staffIds.value.includes(s.id));
    });

    const onKeydownStaff = (e) =>{
        if(e.key === 'Enter' || e.key === 'Tab') return;

        isSelectingStaffByKey = true;
    }

    const onKeydownEnterStaff = (e) =>{
        if(!addStaffId.value) return;

        staffIds.value = [...staffIds.value, addStaffId.value].sort((a, b) => a - b);
        addStaffId.value = null;

        isSelectingStaffByKey = false;
        e.stopPropagation();    //onEnterを動かさない
    }

    const onBlurStaff = () =>{
        isSelectingStaffByKey = false;
        addStaffId.value = null;
    }

    const onSelectedStaff = () =>{
        if(!addStaffId.value) return;
        if(isSelectingStaffByKey) return;

        staffIds.value = [...staffIds.value, addStaffId.value].sort((a, b) => a - b);
        addStaffId.value = null;
    }

    const onUnselectStaff = (unselectedStaffId) =>{
        staffIds.value = staffIds.value.filter((id) => id !== unselectedStaffId);
    }
</script>

<template>
    <fieldset class="min-w-0">
        <legend class="sr-only">担当者</legend>
        <div class="form-row">
            <span>担当者</span>
            <div class="flex flex-col gap-1">
                <div v-if="selectedStaffs.length > 0" class="flex flex-wrap gap-1">
                    <span v-for="s in selectedStaffs" :key="s.id" class="badge bg-reservation-medium text-ink px-2">
                        {{ s.name }}
                        <button type="button"
                            v-if="!props.readonly"
                            @click="onUnselectStaff(s.id)"
                            :aria-label="`${s.name}を外す`">
                            <XMarkIcon class="w-4 h-4"/>
                        </button>
                    </span>
                </div>
                <select v-model="addStaffId"
                        v-if="!props.readonly"
                        @change="onSelectedStaff()"
                        @keydown="onKeydownStaff"
                        @keydown.enter="onKeydownEnterStaff"
                        @blur="onBlurStaff"
                        class="field max-w-full">
                    <option :value="null">担当者を選択</option>
                    <option v-for="s in unselectedStaffs" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
            </div>
        </div>
    </fieldset>
</template>
