<!--
    使用可能な変数
    const reservationForm = useForm({
        client_id: null,
        date: '',
        start_time: '',
        end_time: '',
        staff_ids: [],
        support_type_id: null,
        vehicle_type_choice: null,
        remarks: '',
    });
-->
<script setup>
    import { usePage } from '@inertiajs/vue3'
    import { ref, onMounted, onUnmounted, watch, computed } from 'vue';
    import { useDateInputCommit } from "@/Composables/useDateInputCommit.js"
    import { formatMonthDay } from "@/Utils/formatDate.js"
    import { formatTime } from "@/Utils/formatTime.js"
    import { vehicleTypeLabels } from "@/Utils/vehicleTypeLabel.js"
    import { isPcWidth } from "@/Utils/isPcWidth.js"
    import { isCancelled } from "@/Utils/reservationState.js"
    import { PaperAirplaneIcon, XMarkIcon, TrashIcon, NoSymbolIcon } from '@heroicons/vue/24/outline';

    import StaffPicker from './StaffPicker.vue';

    //--------------------------------------------変数-------------------------------------------
    const page = usePage();

    const props = defineProps({
        form: Object,
        formClients: Array,
        formStaff: Array,   //['id', 'name']
        formSupportTypes: Array,
        popupMode: String,
        selectClientName: String,
        selectReservationId: Number,
        selectReservation: Object,
        cancelForm: Object,
        cancelledReservation: Object,
    });

    const popupPositionLeft = defineModel('popupPositionLeft');
    const popupPositionTop = defineModel('popupPositionTop');

    const popup = ref(null);
    const clientSearchText = ref('');
    const isClientListOpen = ref(false);
    const activeClientIndex = ref(-1) ;
    const clientList = ref(null);
    const isOpenCancelReason = ref(false);

    let popupGapTop = null;
    let popupGapLeft = null;

    const emit = defineEmits(['close', 'submit', 'clear', 'destroy', 'moveWeek', 'cancel']);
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
    const emitMoveWeek = (date, isValid) =>{
        emit('moveWeek', date, isValid);
    }
    const { onChange, onKeyDown, onBlur } = useDateInputCommit(emitMoveWeek);

    //--------------------------------------------関数-------------------------------------------
    /**
     * ポップアップが画面の外に出ないように、位置を範囲内に収める
     * ドラッグ中・表示したとき・位置が変わったときに使う
     */
    const clampPopupPosition = (left, top) =>{
        const rect = popup.value.getBoundingClientRect();

        //画面右、下の限界値（画面サイズからポップアップの大きさを引いた値）
        const maxLeft = document.documentElement.clientWidth - rect.width;
        const maxTop = document.documentElement.clientHeight - rect.height;

        //最小値は0、最大値は上の限界値
        popupPositionLeft.value = Math.min(Math.max(0, left), maxLeft);
        popupPositionTop.value = Math.min(Math.max(0, top), maxTop);
    }

    const popupResizeObserver = new ResizeObserver(() => {
        if(popupPositionTop.value == null) return;
        clampPopupPosition(popupPositionLeft.value, popupPositionTop.value);
    });

    const getClientName = (clientId) =>{
        return props.formClients.find(c => c.id  === clientId)?.last_name;
    }

    //--------------------------------------------computed, watch関数-------------------------------------------
    //ポップアップを開いたまま、別の予約の変更ボタンを押したときなどに位置を直す
    watch([() => props.selectReservationId, () => props.popupMode, popupPositionLeft, popupPositionTop], () => {
        if(popupPositionTop.value == null) return;
        clampPopupPosition(popupPositionLeft.value, popupPositionTop.value);
    }, {flush: 'post'});

    watch(() => props.form.client_id, () => {
        clientSearchText.value = getClientName(props.form.client_id) ?? '';
    }, { immediate: true });

    watch(() => activeClientIndex.value, () => {
        if(!clientList.value || activeClientIndex.value === -1 ) return;
        const targetElement = clientList.value.querySelector(`[data-index="${activeClientIndex.value}"]`);
        targetElement?.scrollIntoView({ block: 'nearest' });
    }, { flush: 'post' });

    //利用者テキストボックスに入力があったら、利用者名か利用者ふりがなの先頭が一致する利用者のみの配列に変換する。
    const filteredClients = computed(() => {
        if(!clientSearchText.value) return props.formClients;
        const trimmedText = clientSearchText.value.trim();
        return props.formClients.filter((c) => c.last_name.startsWith(trimmedText) || c.last_name_kana.startsWith(trimmedText));
    });

    //利用者配列に変更があったら（一覧が開かれるか入力があったら）選択状態を初期化する。
    watch(filteredClients, () => {
        activeClientIndex.value = filteredClients.value.length > 0 ? 0 : -1;
    });
    watch([() => props.selectReservationId, () => props.popupMode], () => {
        onStopCancel();
    });
    //--------------------------------------------event-------------------------------------------
    //ポップアップのヘッダーをクリックしたらドラッグ開始と判断する
    const onDragStart = (e) =>{
        if(!isPcWidth()) return; //スマホは移動できない

        //ポップアップをクリックしたときに位置を取得してずれないようにする
        const popupRect = popup.value.getBoundingClientRect();
        popupGapLeft = e.clientX - popupRect.left;
        popupGapTop = e.clientY - popupRect.top;

        window.addEventListener("pointermove", onDragMove);
        window.addEventListener("pointerup", onDragEnd);
    }

    const onDragMove = (e) =>{
        //マウスの位置から、つかんだ位置のずれを引いた値がポップアップの左上
        const left = e.clientX - popupGapLeft;
        const top = e.clientY - popupGapTop;

        clampPopupPosition(left, top);
    }

    const onDragEnd = () => {
        window.removeEventListener("pointermove", onDragMove);
        window.removeEventListener("pointerup", onDragEnd);
    }

    const onKeydownEscape = (e) =>{
        if(e.key !== 'Escape') return;

        //日本語入力中は閉じない
        if(e.isComposing) return;

        onClose();
    }

    //エンターキーを押したら次の入力欄へ遷移するように
    const onEnter = (e) =>{
        if(e.isComposing) return;   //変換中は無効
        if(e.target.tagName === 'TEXTAREA') return; //備考欄はEnterキーで改行するので遷移しないように
        if(e.target.tagName === 'BUTTON') return; //ボタンはEnterキーで押す動作のままに

        e.preventDefault(); //標準の動作を止める

        const elements = Array.from(popup.value.querySelectorAll('input, select, textarea'));
        const selectableElements = elements.filter(s => !s.matches(':disabled'));
        const rearElements = selectableElements.slice(selectableElements.indexOf(e.target) + 1);
        let nextElement = rearElements.find(el => !(e.target.type === 'radio' && el.type === 'radio' && el.name === e.target.name));
        if(nextElement?.type === 'radio'){
            nextElement = rearElements.find(s =>s.name === nextElement.name  && s.checked) ?? nextElement;
        }
        nextElement?.focus();
    }

    const onClickSearchedClient = (c) =>{
        props.form.client_id = c.id;
        clientSearchText.value = c.last_name;
        isClientListOpen.value = false;
    }
    const onMouseEnterSearchedClient = (index) =>{
        activeClientIndex.value = index;
    }

    const onFocusSearchClientName = () =>{
        isClientListOpen.value = true;
    }

    const onBlurSearchClientName = () =>{
        if(getClientName(props.form.client_id) !== clientSearchText.value) props.form.client_id = null;
        isClientListOpen.value = false;
    }

    const onESCInSearchClientName = (e) =>{
        if (isClientListOpen.value) {
            e.stopPropagation();
            activeClientIndex.value = -1;
            isClientListOpen.value = false;
            clientSearchText.value = "";
            props.form.client_id = null;
        }
    }

    const onArrowDownInSearchClientName = (e) =>{
        e.preventDefault();

        if (!isClientListOpen.value){
            isClientListOpen.value = true;
            return;
        }
        if(activeClientIndex.value < filteredClients.value.length - 1) activeClientIndex.value++;
    }

    const onArrowUpInSearchClientName = (e) =>{
        e.preventDefault();
        if(activeClientIndex.value > -1) activeClientIndex.value--;
    }

    const onEnterInSearchClientName = (e) =>{
        if(isClientListOpen.value && activeClientIndex.value >= 0 && !e.isComposing){
            onClickSearchedClient(filteredClients.value[activeClientIndex.value]);
        }else if(getClientName(props.form.client_id) !== clientSearchText.value){
            e.stopPropagation();
        }
    }
    const onSubmitCancel = () =>{
        emit('cancel');
    }
    const onCancel = () =>{
        isOpenCancelReason.value = true;
    }
    const onStopCancel = () =>{
        isOpenCancelReason.value = false;
        props.cancelForm.reset();
        props.cancelForm.clearErrors();
    }

    //ポップアップを表示したときに、画面からはみ出していれば位置を直す
    onMounted(() => {
        window.addEventListener("keydown", onKeydownEscape);
        popupResizeObserver.observe(popup.value);

        //スマホ、または位置の指定がない場合は何もしない
        if(popupPositionTop.value == null) return;
        clampPopupPosition(popupPositionLeft.value, popupPositionTop.value);
    })

    onUnmounted(() => {
        window.removeEventListener("keydown", onKeydownEscape);
        window.removeEventListener("pointermove", onDragMove);
        window.removeEventListener("pointerup", onDragEnd);
        popupResizeObserver.disconnect();
    })
    </script>

<template>
    <div
        ref="popup"
        :style="popupPositionTop != null ? {top:`${popupPositionTop}px`, left:`${popupPositionLeft}px`, right:'auto'} : {}"
        class="fixed z-10 bg-surface inset-0 max-h-screen overflow-y-auto
        md:rounded md:border md:shadow-lg md:top-0 md:bottom-auto md:left-auto md:right-0 md:w-120">   <!-- md:大きい画面用設定 -->
        <div @pointerdown="onDragStart" class="bg-reservation-medium p-2 cursor-move select-none touch-none flex justify-between">
            <div>
                <h1 v-if="popupMode === 'create'">予約申請</h1>
                <h1 v-else-if="popupMode === 'update'">予約変更</h1>
                <h1 v-else>予約内容</h1>
                <div v-if="popupMode === 'create' && cancelledReservation != null"
                    class="text-xs text-cancelled">
                    {{ cancelledReservation.client.last_name }}様（{{ formatMonthDay(cancelledReservation.date) }} {{ formatTime(cancelledReservation.start_time) }}～）のキャンセルの代わり
                </div>
                <div v-if="popupMode === 'view'
                    && selectReservation
                    && isCancelled(selectReservation)
                    && selectReservation.cancel_reason"
                    class="text-xs text-cancelled">
                    キャンセル理由：{{ selectReservation.cancel_reason }}
                </div>
            </div>
            <button @click="onClose()" @pointerdown.stop>
                <XMarkIcon class="w-5 h-5"/>
            </button>
        </div>
        <fieldset :disabled="popupMode==='view' || isOpenCancelReason" class="p-2 min-w-0" @keydown.enter="onEnter">
            <div class="flex flex-col gap-2">
                <label class="form-row">
                    <span>予約日</span>
                    <input  type="date"
                            v-model="form.date"
                            @change="onChange($event)"
                            @keydown="onKeyDown()"
                            @blur="onBlur($event)"
                            class="field max-w-full"
                            :min="page.props.selectableMinDate"
                            :max="page.props.selectableMaxDate"/>
                </label>
                <div v-if="form.errors.date" class="form-danger">{{ form.errors.date }}</div>

                <fieldset class="min-w-0">
                    <legend class="sr-only">予約時間</legend>
                    <label class="form-row">
                        <span>予約時間</span>
                        <span  class="flex items-center gap-1 w-full min-w-0 ">
                            <input type="time" v-model="form.start_time" class="field min-w-0"/>
                            ～<input type="time" v-model="form.end_time" class="field min-w-0"/>
                        </span>
                    </label>
                </fieldset>
                <div v-if="form.errors.start_time" class="form-danger">{{ form.errors.start_time }}</div>
                <div v-if="form.errors.end_time" class="form-danger">{{ form.errors.end_time }}</div>
                <div>
                    <label class="form-row">
                        <span>利用者</span>
                        <input type="text"
                                v-model="clientSearchText"
                                v-if="popupMode === 'create'"
                                @focus="onFocusSearchClientName"
                                @input="onFocusSearchClientName"
                                @blur="onBlurSearchClientName"
                                @keydown.esc="onESCInSearchClientName"
                                @keydown.down="onArrowDownInSearchClientName"
                                @keydown.up="onArrowUpInSearchClientName"
                                @keydown.enter="onEnterInSearchClientName"
                                autocomplete="off"
                                autocorrect="off"
                                autocapitalize="off"
                                spellcheck="false"
                                class="field max-w-full"/>
                        <div v-else>{{ selectClientName }}</div>
                    </label>
                    <div v-if="form.errors.client_id" class="form-danger">{{ form.errors.client_id }}</div>
                    <div v-if="isClientListOpen && popupMode === 'create'"
                        class="max-h-40 overflow-y-auto border border-line rounded-lg bg-surface ml-[5.5rem]"
                        @mousedown.prevent
                        ref="clientList">
                        <div v-for="(c, index) in filteredClients"
                            :key="c.id"
                            :data-index="index"
                            @click="onClickSearchedClient(c)"
                            @mouseenter="onMouseEnterSearchedClient(index)"
                            :class="{ 'bg-reservation-soft': index === activeClientIndex }"
                            class="cursor-pointer hover:bg-reservation-soft px-2 py-1">
                            {{ c.last_name }}
                        </div>
                    </div>
                </div>
                <!-- 担当者選択 -->
                <StaffPicker v-model="form.staff_ids" :formStaff="formStaff" :readonly="popupMode === 'view'"/>
                <label class="form-row">
                    <span>支援内容</span>
                    <select v-model="form.support_type_id" class="field max-w-full">
                        <option :value="null">支援内容を選択</option>
                        <option v-for="s in formSupportTypes" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                </label>
                <div v-if="form.errors.support_type_id" class="form-danger">{{ form.errors.support_type_id }}</div>

                <fieldset class="min-w-0">
                    <legend class="sr-only">車両</legend>
                    <div class="form-row">
                        <span>車両</span>
                        <div class="flex flex-wrap gap-x-3">
                            <label v-for="(label, value) in vehicleTypeLabels" :key="value" class="mark">
                                <input type="radio" v-model="form.vehicle_type_choice" :value="value" name="vehicle_type_choice"/>
                                {{ label }}
                            </label>
                        </div>
                    </div>
                </fieldset>
                <div v-if="form.errors.vehicle_type_choice" class="form-danger">{{ form.errors.vehicle_type_choice }}</div>

                <label class="form-row">
                    <span>備考</span>
                    <textarea v-model="form.remarks" id="remarks" class="field w-full field-sizing-content"></textarea>
                </label>
                <div v-if="form.errors.remarks" class="form-danger">{{ form.errors.remarks }}</div>
            </div>
        </fieldset>
        <div v-if="isOpenCancelReason" class="p-2">
            <label class="form-row">
                <span>キャンセル理由</span>
                <input class="field w-full" v-model="cancelForm.cancel_reason" maxlength="255" placeholder="空欄でも可"/>
            </label>
            <div v-if="cancelForm.errors.cancel_reason" class="form-danger">{{ cancelForm.errors.cancel_reason }}</div>
            <div class="flex justify-center gap-20">
                <button
                    @click="onSubmitCancel()"
                    :disabled="cancelForm.processing"
                    class="btn btn-outline border-line bg-cancelled-soft text-cancelled">
                    <NoSymbolIcon class="w-5 h-5"/>キャンセルする
                </button>
                <button
                    @click="onStopCancel()"
                    :disabled="cancelForm.processing"
                    class="btn btn-outline border-line bg-surface text-ink">
                    <XMarkIcon class="w-5 h-5"/>やめる
                </button>
            </div>
        </div>
        <div class="pb-2 flex justify-center gap-20"
            v-if="!isOpenCancelReason">
            <!--:disabled="form.processing" ：　フォーム送信中はボタンを無効にする-->
            <button
                v-if="popupMode !=='view'"
                @click="onSubmit()"
                :disabled="form.processing || (popupMode === 'update' && !form.isDirty)"
                class="btn btn-outline border-line bg-reservation-medium text-ink">
                <PaperAirplaneIcon class="w-5 h-5"/>申請
            </button>
            <button
                v-if="popupMode ==='create'"
                @click="onClear()"
                :disabled="form.processing"
                class="btn btn-outline border-line bg-surface text-ink">
                <TrashIcon class="w-5 h-5"/>クリア
            </button>
            <button
                v-if="popupMode ==='update'"
                @click="onCancel()"
                :disabled="form.processing"
                class="btn btn-outline border-line bg-cancelled-soft text-cancelled">
                <NoSymbolIcon class="w-5 h-5"/>キャンセル
            </button>
            <button
                v-if="popupMode ==='update' && page.props.auth.isAdmin"
                @click="onDestroy()"
                :disabled="form.processing"
                class="btn btn-outline border-danger text-danger">
                <TrashIcon class="w-5 h-5"/>削除
            </button>
        </div>
    </div>
</template>
