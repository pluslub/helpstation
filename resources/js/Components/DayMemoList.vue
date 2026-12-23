<script setup>
    import { PlusIcon, PencilIcon, ClockIcon, UserCircleIcon } from '@heroicons/vue/24/outline';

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

<!--
カード（block、relative）
├ 番号（absolute、右下）
├ 変更のボタン（float-right）
├ 内容（蛍光ペンの線）
└ 時刻と担当者（flex flex-wrap、mt-1）
    ├ 時刻（時計のアイコン）
    └ 担当者の並び（人のアイコン）
-->
<template>
    <div class="
        flex
        flex-col
        gap-2
    ">
        <!--メモカード-->
        <div v-if="props.memos.length > 0"
            class="
                flex
                flex-col
                gap-2
            ">
            <div v-for="(m, index) in props.memos"
                :key="m.id"
                class="
                    border-l-4
                    border-memo
                    bg-memo-soft
                    rounded-lg
                    shadow-sm
                    p-1
                    relative
                "
                :class="{ 'pb-3': !(m.staff.length > 0 || m.start_time || m.end_time) }">
                <!--カード番号-->
                <span class="
                    absolute
                    text-memo
                    bottom-0.5
                    right-1
                    text-[12px]
                    leading-none
                ">{{ index+1 }}
                </span>
                <!--変更ボタン-->
                <button @click="onClickEditMemo(m)"
                    v-if="!props.readonly"
                        class="
                            btn
                            btn-outline
                            border-line
                            float-right
                            ml-1
                            mb-1
                            p-1.5
                            max-md:p-2
                        "
                    title="メモを変更">
                    <PencilIcon class="h-4 w-4 stroke-2"/>
                </button>
                <!--内容-->
                <span class="
                        break-words
                        line-clamp-3
                        px-1
                    "
                    :title="m.content">{{ m.content }}
                </span>
                <div v-if="m.staff.length > 0 || m.start_time || m.end_time"
                    class="
                        flex
                        flex-wrap
                        items-center
                        justify-between
                        mt-1
                        pr-4
                    ">
                    <!--時刻-->
                    <span v-if="m.start_time || m.end_time"
                        class="
                            flex
                            gap-x-1
                            items-center
                            text-sm
                            whitespace-nowrap
                        ">
                        <ClockIcon class="w-4 h-4 stroke-2"/>{{ formatMemoTime(m) }}
                    </span>
                    <!--担当者-->
                    <div v-if="m.staff.length > 0"
                        class="
                            flex
                            flex-wrap
                            gap-x-1
                            items-center
                        ">
                        <UserCircleIcon class="w-4 h-4 stroke-2"/>
                        <span v-for="s in m.staff"
                        :key="s.id"
                            class="text-sm">
                        {{ s.name }}</span>
                    </div>
                </div>
            </div>
        </div>
        <!--新規追加-->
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
                        max-md:p-2
                        justify-center
                        font-normal"
                    title="メモを追加">
                <PlusIcon class="w-4 h-4 stroke-2"/>メモ
            </button>
        </div>
    </div>
</template>
