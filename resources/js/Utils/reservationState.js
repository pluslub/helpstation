// 予約の状態判定ファイル

// カード状態チェック
export const isProvisional = (res) => res.status === 'provisional';
export const isCancelled = (res) => res.cancelled_at != null;

// スタッフが選ばれているか
export const hasStaff = (r, staffId) => r.staff_assignments.some(a => a.staff_id === staffId);

// 車両チェック
export const isNotUseCar = (res) => res.vehicle_type_choice === 'none';
export const isPrivateCar = (res) => res.vehicle_type_choice === 'private_car';
