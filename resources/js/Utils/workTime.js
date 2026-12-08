import { sliceTime } from '@/Utils/timeRange.js'

// 実際に働ける時間
export const getWorkTime = (shift) =>{
    let workStartTime = shift.start ? sliceTime(shift.start) : "";
    let workEndTime = shift.end ? sliceTime(shift.end) : "";
    return {start: workStartTime, end: workEndTime}
}
