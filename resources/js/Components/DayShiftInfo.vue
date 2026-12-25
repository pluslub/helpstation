<script setup>
    import { computed } from 'vue'
    import { usePage } from '@inertiajs/vue3';
    import { overlapTime } from '@/Utils/timeRange.js'
    import { getWorkTime } from '@/Utils/workTime.js'
    import { formatTime } from '@/Utils/formatTime.js'
    import { hasStaff, isCancelled } from "@/Utils/reservationState.js"
    import { isProvisionalShift } from "@/Utils/shiftState.js"

    import TimeText from './TimeText.vue';

    import { ArrowPathIcon } from '@heroicons/vue/16/solid';

    const props = defineProps({
        //絞り込み前の予約配列
        //reservationsの構造
        // reservations:Array：'client','supportType','vehicle','staffAssignments.staff'
        shifts: Array,
        desiredOffs: Array,
        dayOffs: Array,
        privateCars: Object,
        allReservations: Array,
        day: Object,
        openedReservationId: Number,
        shiftClickableDate: String,
        highlightedDate: String,
        highlightedTime: Object,
        clickableShift: { type: Boolean, default: false},
        clickableDayOff: { type: Boolean, default: false},
        attached: { type: Boolean, default: false }
    });

    const page = usePage();

    const emit = defineEmits(['click-shift']);

    const shiftRowCount = computed(() => Math.ceil((props.shifts?.length ?? 0) / 2))

    const hasShiftInfo = () => {
        return props.shifts?.length > 0 || props.dayOffs?.length > 0 || props.desiredOffs?.length > 0;
    }

    const clickableShiftByDay = (day) => {
        return props.clickableShift && (props.shiftClickableDate  == null || props.shiftClickableDate  === day.date);
    }

    const checkUsePrivateCar = (shift, day) => {
        return props.privateCars[`${shift.staffId}-${day.date}`];
    };

    //入力中の日付・時間に、このシフトの職員が対応できるか
    const isAvailableShift = (shift, day) =>{
        // 目立たせる時間がない・違う日
        if(!props.highlightedTime) return false;
        if(day.date !== props.highlightedDate) return false;

        const workTime = getWorkTime(shift)
        const workStartTime = workTime.start;
        const workEndTime = workTime.end || '23:59';

        // 入力の時間（終了が空なら開始と同じ）
        const inputStartTime = props.highlightedTime.start_time;
        const inputEndTime = props.highlightedTime.end_time || inputStartTime;

        // 働ける時間に収まらない
        if(inputStartTime < workStartTime || workEndTime < inputEndTime) return false;

        //その日、同じ時間に担当している予約がある（編集中の予約は除く）
        const isBusy = props.allReservations.some(r =>
            r.id !== props.openedReservationId
            && r.date.slice(0, 10) === day.date
            && hasStaff(r, shift.staffId)
            && overlapTime(r.start_time, r.end_time, inputStartTime, inputEndTime)
            && !isCancelled(r)
        );
        return !isBusy;
    }

    const showWorkTime = (shift) => {
        const workTime = getWorkTime(shift);
        return {start: formatTime(workTime.start), end: formatTime(workTime.end)};
    }

    const shiftWorkTime = computed(() => {
        return (props.shifts ?? []).map((shift) => {
            return { ...shift,
                    displayTime: showWorkTime(shift),
                    appliedTime: showWorkTime(shift.applied),
            };
        })
    });

    const displayAppliedTime = (shift) => {
        const appliedWorkTime = showWorkTime(shift.applied)

        if(shift.applied.amOff && shift.applied.pmOff) return  "申請：休み";

        let displayString =  "申請：" + appliedWorkTime.start + " - " + appliedWorkTime.end;

        if(shift.applied.amOff) return displayString + "(AM休)";
        if(shift.applied.pmOff) return displayString + "(PM休)";
        return displayString;
    };

    const onClickShift = (date, shift) => {
        emit('click-shift', date, shift);
    }
</script>

<!--
行のボタン（grid grid-cols-subgrid col-span-2）
├ 1行目
│   ├ 名前
│   └ 時刻・札のかたまり
└ 2行目（変更のある職員だけ、スマホ版だけ）
    ├ 1つ目のマス：「申請」
    └ 2つ目のマス：申請の時刻（始業・「-」・終業）と、（AM休）など
-->
<template>
    <div v-if="hasShiftInfo(day)"
        class="bg-shift-soft p-1 text-sm"
        :class="attached ? 'rounded-b-lg' : 'border-t-4 border-shift rounded-lg'">
        <div class="
            grid
            grid-cols-[minmax(0,max-content)_1fr]
            max-md:grid-cols-[minmax(0,max-content)_1fr_minmax(0,max-content)_1fr]
            max-md:grid-flow-col
            max-md:grid-rows-[repeat(var(--shift-rows),auto)]
        "
            :style="{ '--shift-rows': shiftRowCount }">
            <button v-for="shift in shiftWorkTime"
                    :key="shift.id"
                    class="
                        grid
                        grid-cols-subgrid
                        col-span-2
                        items-baseline
                        rounded
                        text-left
                    "
                    type="button"
                    @click="onClickShift(day.date, shift)"
                    :disabled="!clickableShiftByDay(day)"
                    :class="{   'cursor-pointer hover:bg-reservation-soft' : clickableShiftByDay(day),
                                'bg-highlight-soft' : isAvailableShift(shift, day),
                                'bg-provisional-soft' : isProvisionalShift(shift)}">
                <span :title="shift.name" class="truncate min-w-0">{{ shift.name }}</span>
                <!--時刻・バッジ-->
                <span class="flex flex-wrap items-baseline gap-x-1 min-w-0 text-xs tabular-nums">
                    <span class="flex items-baseline whitespace-nowrap">
                        <!--始業時刻-->
                        <span class="w-[4.5ch] flex justify-end">
                            <span class="rounded px-0.5"
                                :class="{ 'bg-shift-private-car' : shift.displayTime.start
                                                                && checkUsePrivateCar(shift, day)?.start }"
                            ><TimeText :time="shift.displayTime.start"/></span>
                        </span>-
                        <!--終業時刻-->
                        <span class="w-[4.5ch] flex">
                            <span class="rounded px-0.5"
                                :class="{ 'bg-shift-private-car' : shift.displayTime.end
                                                                && checkUsePrivateCar(shift, day)?.end }"
                            ><TimeText :time="shift.displayTime.end"/></span>
                        </span>
                    </span>
                    <!--バッジ-->
                    <span v-if="shift.amOff || shift.pmOff || shift.changed" class="flex items-center gap-0.5">
                        <span v-if="shift.amOff" class="badge bg-rest text-rest-soft text-xs">AM</span>
                        <span v-else-if="shift.pmOff" class="badge bg-rest text-rest-soft text-xs">PM</span>
                        <span v-if="shift.changed"
                            class="badge bg-rest text-rest-soft"
                            :title="displayAppliedTime(shift)">
                            <ArrowPathIcon class="w-3 h-3"/>
                        </span>
                    </span>
                </span>
                <template v-if="shift.changed">
                    <span class="md:hidden text-xs text-ink-muted text-right">申請</span>
                    <span class="flex items-baseline md:hidden text-xs text-ink-muted tabular-nums">
                        <template v-if="!shift.applied.amOff || !shift.applied.pmOff">
                            <span class="w-[4.5ch] flex justify-end">
                                <TimeText :time="shift.appliedTime.start"
                                        class="px-0.5"/></span>-
                            <span class="w-[4.5ch] flex">
                                <TimeText :time="shift.appliedTime.end"
                                        class="px-0.5"/></span>

                            <span v-if="shift.applied.amOff">
                                (AM休)
                            </span>
                            <span v-else-if="shift.applied.pmOff">
                                (PM休)
                            </span>
                        </template>
                        <span v-else>休み</span>
                    </span>
                </template>
            </button>
        </div>
        <div v-if="props.dayOffs?.length > 0 || props.desiredOffs?.length > 0" class= "pt-2">
            <div v-if="props.dayOffs?.length > 0" class="flex items-start">
                <span class="shrink-0">休：</span>
                <div class="flex flex-wrap gap-x-3 gap-y-0.5 flex-1 min-w-0">
                    <button type="button"
                            v-for="(dayOffStaff, index) in props.dayOffs ?? []" :key="dayOffStaff.id"
                            class="flex items-center gap-1 rounded"
                            :disabled="!clickableDayOff"
                            :class="{ 'cursor-pointer hover:bg-reservation-soft' : clickableDayOff }"
                            @click="onClickShift(day.date, dayOffStaff)">
                        <span class="whitespace-nowrap">{{ dayOffStaff.name }}</span>
                        <span v-if="dayOffStaff.changed"
                            class="badge bg-rest text-rest-soft"
                            :title="displayAppliedTime(dayOffStaff)">
                            <ArrowPathIcon class="w-3 h-3"/>
                        </span>
                    </button>
                </div>
            </div>
            <div v-if="props.desiredOffs?.length > 0" class="flex items-start">
                <span class="shrink-0">希望休：</span>
                <div class="flex flex-wrap gap-x-3 gap-y-0.5 flex-1 min-w-0">
                    <button type="button"
                            v-for="(desiredOffStaff, index) in props.desiredOffs ?? []" :key="desiredOffStaff.id"
                            class="flex items-center gap-1 rounded"
                            :class="{ 'cursor-pointer hover:bg-reservation-soft' : clickableDayOff }"
                            :disabled="!clickableDayOff"
                            @click="onClickShift(day.date, desiredOffStaff)">
                        <span class="whitespace-nowrap">{{ desiredOffStaff.name }}</span>
                        <span v-if="desiredOffStaff.amOff && !desiredOffStaff.pmOff"
                                class="badge bg-rest text-rest-soft text-xs">AM</span>
                        <span v-if="!desiredOffStaff.amOff && desiredOffStaff.pmOff"
                                class="badge bg-rest text-rest-soft text-xs">PM</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
