<script setup>
    import { onMounted, onUnmounted } from 'vue';
    import { usePage } from '@inertiajs/vue3';
    import { PaperAirplaneIcon, XMarkIcon, TrashIcon } from '@heroicons/vue/24/outline';

    import StaffPicker from './StaffPicker.vue';

    const page = usePage();
    const props = defineProps({
        form: Object,
        formStaff: Array,
        popupMode: String,
    })

    const emit = defineEmits(['close', 'submit', 'clear', 'destroy'])

    const onClose = () =>{
        emit('close');
    }
    const onSubmit = () =>{
        emit('submit');
    }
    const onClear = () =>{
        emit('clear');
    }
    const onDestroy = () =>{
        emit('destroy');
    }

    const onKeydownEscape = (e) =>{
        if(e.key !== 'Escape') return;

        //日本語入力中は閉じない
        if(e.isComposing) return;

        onClose();
    }

    onMounted(() => {
        window.addEventListener("keydown", onKeydownEscape);
    })

    onUnmounted(() => {
        window.removeEventListener("keydown", onKeydownEscape);
    })
</script>

<template>
    <div class="fixed z-10 bg-surface inset-0 max-h-screen overflow-y-auto
        md:rounded md:border md:shadow-lg md:top-0 md:bottom-auto md:left-auto md:right-0 md:w-120">
        <!--ヘッダー-->
        <div class="bg-memo-medium p-2 flex justify-between">
            <h1 v-if="popupMode === 'create'">メモ作成</h1>
            <h1 v-if="popupMode === 'update'">メモ変更</h1>
            <button @click="onClose()"
                    aria-label="閉じる">
                <XMarkIcon class="w-5 h-5"/>
            </button>
        </div>
        <div class="flex flex-col gap-2 p-2">
            <!--メモ日付-->
            <label class="form-row">
                <span>日付</span>
                <input type="date"
                        v-model="form.date"
                        class="field max-w-full"
                        :min="page.props.selectableMinDate"
                        :max="page.props.selectableMaxDate"/>
            </label>
            <div v-if="form.errors.date" class="form-danger">{{ form.errors.date }}</div>
            <!--メモ時間入力欄-->
            <fieldset class="min-w-0">
                <legend class="sr-only">時刻</legend>
                <label class="form-row">
                    <span>時刻</span>
                    <span class="flex items-center gap-1 w-full min-w-0">
                        <input type="time" v-model="form.start_time" class="field min-w-0"/>
                        ～<input type="time" v-model="form.end_time" class="field min-w-0"/>
                    </span>
                </label>
            </fieldset>
            <div v-if="form.errors.start_time" class="form-danger">{{ form.errors.start_time }}</div>
            <div v-if="form.errors.end_time" class="form-danger">{{ form.errors.end_time }}</div>
            <!-- 担当者選択 -->
            <StaffPicker v-model="form.staff_ids" :formStaff="formStaff"/>
            <label class="form-row">
                <span>内容</span>
                <textarea v-model="form.content" class="field w-full field-sizing-content"></textarea>
            </label>
            <div v-if="form.errors.content" class="form-danger">{{ form.errors.content }}</div>
        </div>
        <!--ボタン群-->
        <div class="pb-2 flex justify-center gap-20">
            <button
                    @click="onSubmit()"
                    :disabled="form.processing || !form.content || !form.isDirty"
                    class="btn btn-outline border-line bg-memo-medium text-ink">
                <PaperAirplaneIcon class="w-5 h-5"/>
                <span v-if="popupMode === 'create'">登録</span>
                <span v-if="popupMode === 'update'">変更</span>
            </button>
            <button
                v-if="popupMode ==='create'"
                @click="onClear()"
                :disabled="form.processing"
                class="btn btn-outline border-line bg-surface text-ink">
                <TrashIcon class="w-5 h-5"/>クリア
            </button>
            <button
                v-if="popupMode ==='update' && page.props.auth.isAdmin"
                @click="onDestroy()"
                :disabled="form.processing"
                class="btn btn-outline border-danger text-danger">
                <TrashIcon class="w-5 h-5"/>削除
            </button>
            <button @click="onClose()"
                    class="btn btn-outline border-line bg-surface text-ink">閉じる
            </button>
        </div>
    </div>
</template>
