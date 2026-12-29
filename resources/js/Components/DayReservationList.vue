<script setup>
    import { usePage } from '@inertiajs/vue3';

    import { isPrivateCar, isNotUseCar, isProvisional, isCancelled } from "@/Utils/reservationState.js"
    import { overlapTime } from "@/Utils/timeRange.js"
    import { getVehicleTypeShortLabel } from "@/Utils/vehicleTypeLabel.js"

    import TimeText from './TimeText.vue';

    //Heroicons
    import { PencilIcon, EyeIcon, ClockIcon, ArrowUturnLeftIcon, PlusIcon, UserCircleIcon } from '@heroicons/vue/24/outline';
    import { ArrowPathIcon, ExclamationTriangleIcon, ArrowsRightLeftIcon } from '@heroicons/vue/16/solid';
    import { formatMonthDay } from '../Utils/formatDate';


    const props = defineProps({
        reservations: Array,
        openedReservationId: Number,
        highlightedDate: String,
        highlightedTime: Object,
        readonly: { type: Boolean, default: false},
        reservationNumberMap: { type: Object, default: () => ({}) }
    });

    const emit = defineEmits(['update', 'approve', 'view', 'undo-cancel', 'cancel-replace']);

    const page = usePage();

    const isOverlapping = (reservation) => {
        if(!props.highlightedTime) return false;
        if(isCancelled(reservation)) return false;
        if(reservation.id === props.openedReservationId) return false;
        if(reservation.date.slice(0, 10) !== props.highlightedDate) return false;

        return overlapTime(reservation.start_time, reservation.end_time,
                            props.highlightedTime.start_time, props.highlightedTime.end_time);
    }

    const showRemarks = (res) =>{
        return res.remarks
        || res.cancel_reason
        || res.replacements.length > 0
        || res.replaced_reservation;
    }

    //予約ごとの表示背景を変える
    const cardClass = (res) => {
        let borderClass = null;
        if(isCancelled(res)){
            borderClass = 'border-l-4 border-cancelled';
        }else if(isProvisional(res)){
            borderClass = 'border-2 border-dashed border-provisional-line';
        }else{
            borderClass = 'border-l-4 border-reservation';
        }

        let backgroundClass = null;
        if(isCancelled(res)){   //キャンセルの予約
            backgroundClass = 'bg-cancelled-soft';
        }else if(res.id === props.openedReservationId){   //開いている予約
            backgroundClass = 'bg-reservation-soft';
        }else if(isOverlapping(res)){   //入力中の時間と重なる予約
            backgroundClass = 'bg-highlight-danger';
        }else if(isProvisional(res)){   //仮登録
            backgroundClass = 'bg-provisional-soft';
        }else{
            backgroundClass = 'bg-surface';
        }

        let ringClass = null;
        if(res.id === props.openedReservationId){   //開いている予約
            ringClass = 'ring-2 ring-reservation';
        }

        let textClass = null;
        if(isCancelled(res)){
            textClass = 'text-cancelled';
        }else{
            textClass = 'text-ink';
        }

        return [borderClass, backgroundClass, ringClass, textClass];
    }

    /**
     * ポップアップを出す位置の基準を作る。左右はその日の列の端（カードにかぶらないように）、上は押したボタンの高さ
     * @param e
     */
    const getPopupTargetRect = (e) => {
        const dayColumnRect = e.currentTarget.closest('[data-day-column]').getBoundingClientRect();
        const buttonRect = e.currentTarget.getBoundingClientRect();
        const rect = { left: dayColumnRect.left, right: dayColumnRect.right, top: buttonRect.top, bottom: buttonRect.bottom };
        return rect;
    }

    const onClickUpdateButton = (res, e) => {
        const rect = getPopupTargetRect(e);
        emit('update', res, rect);
    }

    const onClickApproveButton = (res) => {
        emit('approve', res);
    }

    const onClickViewButton = (res, e) => {
        const rect = getPopupTargetRect(e);
        emit('view', res, rect);
    }

    const onClickCancelReplaceButton = (res, e) => {
        const rect = getPopupTargetRect(e);
        emit('cancel-replace', res, rect);
    }

    const onClickUndoCancel = (res) => {
        emit('undo-cancel', res);
    }
</script>


<!--
カード（block、relative）
├ 番号（absolute、右下）……今のまま
├ 上の部分（block）
│   ├ ボタンの並び（float-right）  ← いちばん先に書く
│   ├ 利用者名（inline）
│   └ 支援内容と私用車の●（inline）
├ 備考の部分（block）
│   ├ 備考
│   ├ 理由
│   └ 代わりの予約の行
├ 担当者と時刻（flex flex-wrap-reverse）
│   ├ 担当者の並び（flex flex-wrap）
│   └ 時刻
└ バッジ（flex flex-wrap）
-->
<template>
    <div class="
        flex
        flex-col
        gap-2
    ">
        <div v-for="res in props.reservations ?? []" :key="res.id">
            <div :class="cardClass(res)"
                class="
                    relative
                    p-1
                    pb-1.5
                    pl-2
                    rounded-lg
                    shadow-sm
                ">
                <!--番号-->
                <span v-if="props.reservationNumberMap[res.id]"
                    class="
                        absolute
                        bottom-0.5
                        right-1
                        text-[12px]
                        leading-none
                        text-ink-muted
                    ">
                    {{ props.reservationNumberMap[res.id] }}
                </span>

                <!-- 予約操作ボタン -->
                <div class="
                    float-right
                    ml-1
                    mb-1
                    flex
                    gap-1
                ">
                    <button title="仮登録"
                            v-if="isProvisional(res) && !isCancelled(res)"
                            :disabled="!page.props.auth.isAdmin || props.readonly"
                            @click="onClickApproveButton(res)"
                            class="
                                btn
                                btn-outline
                                border-line
                                bg-reservation-soft
                                text-provisional
                                p-1.5
                                max-md:p-2
                            ">
                            <ClockIcon class="h-4 w-4 stroke-2"/>
                    </button>
                    <button title="編集"
                        v-if="page.props.auth.canEditReservation && !props.readonly && !isCancelled(res)"
                        @click="onClickUpdateButton(res, $event)"
                        class="
                            btn
                            btn-outline
                            border-line
                            p-1.5
                            max-md:p-2
                        ">
                        <PencilIcon class="h-4 w-4 stroke-2"/>
                    </button>
                    <button title="閲覧"
                        v-if="(!page.props.auth.canEditReservation || isCancelled(res)) && !props.readonly"
                        @click="onClickViewButton(res, $event)"
                        class="btn btn-outline border-line p-1.5 max-md:p-2">
                        <EyeIcon class="h-4 w-4 stroke-2"/>
                    </button>
                    <button title="代わりの予約を追加"
                        v-if="isCancelled(res) && !props.readonly"
                        @click="onClickCancelReplaceButton(res, $event)"
                        class="
                            btn
                            btn-outline
                            border-line
                            p-1.5
                            max-md:p-2
                        ">
                        <PlusIcon class="h-4 w-4 stroke-2"/>
                    </button>
                    <button title="キャンセルした予約を元に戻す"
                        v-if="isCancelled(res)
                            && !res.active_replacements_exists
                            && !props.readonly
                            && (!res.replaced_reservation || isCancelled(res.replaced_reservation))"
                        @click="onClickUndoCancel(res)"
                        class="
                            btn
                            btn-outline
                            border-line
                            p-1.5
                            max-md:p-2
                        ">
                        <ArrowUturnLeftIcon class="h-4 w-4 stroke-2"/>
                    </button>
                </div>

                <!-- 利用者名 -->
                <span class="
                        mr-2
                        inline-block
                        max-w-full
                    "
                    :class="isCancelled(res) ? 'line-through' : 'marker-client'"
                >{{ res.client.last_name }}</span>
                <!-- 支援内容 -->
                <span class="
                    break-words
                    inline-block
                    max-w-full
                ">
                    <!-- 支援内容 -->
                    <span :title="res.support_type?.name ?? '削除済'">
                            {{ res.support_type?.name ?? '削除済'}}
                    </span>
                    <!-- 私用車マーク -->
                    <span v-if="isPrivateCar(res)"
                            class="
                                inline-block
                                align-middle
                                rounded-full
                                bg-ink
                                w-2
                                h-2
                                mx-1
                            "
                            title="私用車">
                    </span>
                </span>
                <!-- 備考・キャンセル理由 -->
                <div v-if="showRemarks(res)">
                    <span v-if="res.remarks"
                        :title="res.remarks"
                        class="
                            text-ink-muted
                            break-words
                            line-clamp-2
                            text-xs
                            mt-1
                        ">
                        {{ res.remarks }}
                    </span>
                    <span v-if="res.cancel_reason"
                        class="
                            text-ink-muted
                            break-words
                            line-clamp-2
                            text-xs
                            mt-1
                        ">
                        理由：{{ res.cancel_reason }}
                    </span>
                    <!--キャンセル処理-->
                    <span v-if="res.replaced_reservation !== null"
                        class="
                            text-xs
                            text-ink-muted
                            block
                        ">
                        {{ `→${ res.replaced_reservation.client.last_name }様（${ formatMonthDay(res.replaced_reservation.date) }）から` }}
                    </span>
                    <span v-for="rep in res.replacements"
                        :key="rep.id"
                        class="
                            text-xs
                            text-cancelled
                            block
                        "
                        :class="{ 'line-through': isCancelled(rep) }">
                        {{ `←${rep.client.last_name}様（${ formatMonthDay(rep.date) }）へ` }}
                    </span>
                </div>
                <div class="
                    gap-x-1
                    flex
                    flex-wrap
                    items-center
                    justify-between
                ">
                     <!--時刻ラベル-->
                    <span class="
                            flex
                            shrink-0
                            text-sm
                            items-center
                            mt-1
                        "
                    >
                        <ClockIcon class="w-4 h-4 stroke-2"/>
                        <span class="
                                relative
                            "
                            :class="[isCancelled(res) ? `
                                before:content-['']
                                before:absolute
                                before:top-1/2
                                before:-translate-y-1/2
                                before:inset-x-0
                                before:h-[1.0px]
                                before:bg-current` : '']">
                            <TimeText :time="res.start_time"/>-<TimeText :time="res.end_time"/>
                        </span>
                    </span>
                    <!--担当者-->
                    <span class="
                        flex
                        flex-wrap
                        gap-x-1
                        items-center
                        mt-1
                    ">
                        <UserCircleIcon class="h-4 w-4 stroke-2"/>
                        <span v-for="assignedStaff in res.staff_assignments"
                            :key="assignedStaff.staff_id ?? 'none'"
                            class="
                                flex
                                gap-x-1
                            ">
                            <span class="text-sm">{{ assignedStaff.staff?.name ?? '未定' }}</span>
                            <span v-if="assignedStaff.staff_id === null && !isCancelled(res)">
                                <ExclamationTriangleIcon class="w-4 h-4 text-unassigned"/>
                            </span>
                        </span>
                    </span>
                </div>
                <!-- バッジ -->
                <div class="
                    flex
                    flex-wrap
                    gap-1
                    mt-1
                ">
                    <div v-if="!isPrivateCar(res) && !isNotUseCar(res)"
                        class="badge font-bold"
                        :title="res.vehicle?.name"
                        :class="res.vehicle_type_choice === 'care_vehicle' ? 'bg-care-vehicle-soft text-care-vehicle' : 'bg-company-car-soft text-company-car'">
                        {{ getVehicleTypeShortLabel(res.vehicle_type_choice) }}
                    </div>
                    <div v-if="res.vehicle_reassigned_flag"
                        class="badge bg-reassigned text-white"
                        title="配車変更">
                        <ArrowPathIcon class="w-4 h-4"/>
                    </div>
                    <!-- 予約変更バッジ
                        前月25日以降に予約を変更すると表示される
                    -->
                    <div v-if="res.reservation_changes_exists"
                        class="badge bg-changed-soft text-changed"
                        title="変更">
                        <ArrowPathIcon class="w-4 h-4"/>変更
                    </div>
                    <!-- 取消バッジ -->
                    <div v-if="isCancelled(res)"
                        class="badge bg-cancelled text-cancelled-soft"
                        title="取消">取消
                    </div>
                    <!-- キャンセル変更先バッジ -->
                    <div v-if="res.replaced_reservation !== null"
                        class="badge bg-surface border border-ink-muted text-ink"
                        title="取消枠">
                        <ArrowsRightLeftIcon class="w-4 h-4"/>取消枠
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
