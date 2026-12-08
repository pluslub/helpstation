//管理者による変更をチェックし、１件分のシフトデータを出力する。
export const effective = (s) => {
    const changed = s.admin_modified_flag;
    const amOff = changed ? s.modified_am_off : s.applied_am_off;
    const pmOff = changed ? s.modified_pm_off : s.applied_pm_off;

    return {
        staffId : s.shift.staff_id,
        id : s.id,
        name: s.shift.staff.name,
        applied: {  start:s.applied_start_time,
                    end:s.applied_end_time,
                    amOff:s.applied_am_off,
                    pmOff:s.applied_pm_off
                },
        start: changed ? s.modified_start_time : s.applied_start_time,
        end: changed ? s.modified_end_time : s.applied_end_time,
        amOff: amOff,
        pmOff: pmOff,
        changed,
        desiredOff: s.applied_desired_off && (amOff || pmOff),
        approved: s.approval_flag,
    }
};
