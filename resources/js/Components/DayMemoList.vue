<script setup>
    import { PlusIcon, PencilIcon } from '@heroicons/vue/24/outline';

    const props = defineProps({
        memos: { type: Array, default: () => []},
        mode: String,
        readonly: { type: Boolean, default: false},
    });

    const emit = defineEmits(['add-memo', 'edit-memo']);
    const onClickAddMemo = () => {
        emit('add-memo');
    }
    const onClickEditMemo = (m) => {
        emit('edit-memo', m);
    }

    const formatMemoTime = (m) => {
        let text = "";
        const start = m.start_time ? m.start_time.slice(0, 5) : "";
        const end = m.end_time ? m.end_time.slice(0, 5) : "";

        if(start && end){
            text = start + '〜' + end;
        }
        else if(start){
            text = start + '〜';
        }
        else if(end){
            text = '〜' + end;
        }
        return text;
    }
</script>

<template>
    <div class="flex flex-col gap-2">
        <div v-if="props.memos.length > 0" class="flex flex-col gap-2">
            <div v-for="(m, index) in props.memos"
                :key="m.id"
                class="grid
                    grid-cols-[4.5rem_minmax(0,1fr)_auto]
                    border-l-4 border-memo
                    bg-memo-soft
                    rounded-lg
                    shadow-sm
                    p-1
                    gap-x-1
                    max-md:grid-cols-[7rem_1fr_auto]
                    md:max-2xl:grid-cols-[minmax(0,1fr)_auto]
                    relative"
                :class="{ 'pb-3': !(m.staff.length > 0 || m.start_time || m.end_time) }">
                <!--カード番号-->
                <span class="absolute
                    text-memo
                    bottom-0.5
                    right-1
                    text-[12px]
                    leading-none">
                    {{ index+1 }}
                </span>
                <span class="col-start-1
                        row-start-1
                        col-span-2
                        md:max-2xl:col-span-1
                        break-words
                        line-clamp-3
                        min-w-0
                        self-center"
                    :title="m.content">
                    <span class="marker-memo px-1">{{ m.content }}</span>
                </span>
                <button @click="onClickEditMemo(m)"
                    v-if="!props.readonly"
                        class="btn
                        btn-outline
                        border-line
                        p-1.5
                        max-md:p-2
                        row-start-1
                        col-start-3
                        md:max-2xl:col-start-2
                        self-start"
                    :class="{'max-md:row-span-2 max-md:row-start-1': m.staff.length > 0 || m.start_time || m.end_time}"
                    title="メモを変更">
                    <PencilIcon class="h-4 w-4 stroke-2"/>
                </button>
                <div v-if="m.staff.length > 0"
                    class="grid
                        grid-cols-2
                        gap-x-1
                        min-w-0
                        col-start-1
                        row-start-2
                        md:max-2xl:row-start-3
                        md:max-2xl:col-span-2
                        md:max-2xl:flex
                        md:max-2xl:flex-wrap"
                    :class="{'md:max-2xl:mt-0': m.start_time || m.end_time}">
                    <span v-for="s in m.staff"
                    :key="s.id"
                        class="text-sm
                        truncate">
                    {{ s.name }}</span>
                </div>
                <span v-if="m.start_time || m.end_time"
                    class="col-start-2
                        row-start-2
                        col-span-2
                        text-sm
                        self-center
                        whitespace-nowrap
                        md:max-2xl:col-start-1
                        max-md:col-span-1">
                    {{ formatMemoTime(m) }}</span>
            </div>
        </div>
        <div v-if="!props.readonly">
            <button @click="onClickAddMemo()"
                    class="btn
                        rounded-lg
                        bg-memo-soft
                        border
                        border-dashed
                        border-memo
                        text-ink-muted
                        w-full
                        p-1
                        justify-center
                        max-md:p-2
                        font-normal"
                    title="メモを追加">
                <PlusIcon class="w-5 h-5"/>メモ
            </button>
        </div>
    </div>
</template>
