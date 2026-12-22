<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use App\Models\Reservation;
use App\Models\ReservationStaff;
use App\Models\ShiftDetail;
use App\Models\Vehicle;
use App\Models\Client;
use App\Models\Staff;
use App\Models\SupportType;
use App\Models\Memo;
use App\Http\Requests\ReservationIndexRequest;
use App\Http\Requests\ReservationMonthRequest;
use App\Http\Requests\ReservationStoreRequest;
use App\Http\Requests\ReservationUpdateRequest;
use App\Http\Requests\ReservationApproveRequest;
use App\Http\Requests\ReservationDestroyRequest;
use App\Http\Requests\ReservationCancelRequest;
use App\Http\Requests\ReservationUncancelRequest;
use App\Services\CurrentStaffService;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

/**
 * 予約一覧画面のコントローラ
 */
class ReservationController extends Controller
{
    private function getReservations(Carbon $start, Carbon $end){
        $cutoffDay = config('helpstation_setting.change_mark_cutoff_day');

        return Reservation::with([
                    'client',
                    'supportType',
                    'vehicle',
                    'staffAssignments.staff',
                    'replacements.client',
                    'replacedReservation.client'
                ])
                ->withExists([
                    'reservationChanges' =>
                        fn($query) => $query->whereRaw(
                            "reservation_change.created_at >= DATE_ADD(DATE_FORMAT(DATE_SUB(reservation.date, INTERVAL 1 MONTH), '%Y-%m-01'), INTERVAL ? DAY)",
                            [$cutoffDay]),
                    'replacements as active_replacements_exists' =>
                        fn($query) => $query->notCancelled(),
                ])
                ->whereBetween('date', [$start, $end])      //date列で日曜日から土曜日だけに絞る
                ->orderBy('date')
                ->orderBy('start_time')    //date列→start_time列→id列で並べ替え
                ->orderBy('id')
                ->get();                                    //データベースに問い合わせる
    }

    private function getShifts(Carbon $start, Carbon $end){
        //shift_detail → shift → staffとたどってレコードを読み込む。
        //staffテーブルはidとnameしか使わないので絞る
        return ShiftDetail::with('shift.staff:id,name')
                ->whereBetween('date', [$start, $end])
                ->get();                               //データベースに問い合わせる
    }

    private function getMemos(Carbon $start, Carbon $end){
        return Memo::with('staff:id,name')
                ->whereBetween('date', [$start, $end])
                ->orderBy('date')   //日付順⇒開始時刻がありを先に⇒開始時刻順⇒登録順にならぶ
                ->orderByRaw('start_time IS NULL')
                ->orderBy('start_time')->orderBy('id')
                ->get();                               //データベースに問い合わせる
    }

    private function getSundayList(Carbon $start, Carbon $end){
        $sundayList = [];

        $current = $start->copy();
        while($current <= $end){
            $sundayList[] = $current->toDateString();
            $current->addWeek();
        }
        return $sundayList;
    }

    private function getStatusByRole($role){
        return $role === 'admin' ? 'approved' : 'provisional';
    }

    private function getStaffRows(array $staffIds){
        //array_map(変換のしかた, 配列)
        //fn(引数) => (戻り値)
        $staffRows = array_map(fn($staffId) => ['staff_id' => $staffId], $staffIds);
        return $staffRows;
    }

    //ログ出力のためのデータを作成する。
    private function getReservationDetailLog(Reservation $reservation){
        $staffIdArray = $reservation->staffAssignments()->pluck('staff_id')->filter()->values()->all();
        $staffIds = ['staff_ids' => $staffIdArray];

        $logReservationArray = $reservation->only([ 'date',
                                                    'start_time',
                                                    'end_time',
                                                    'client_id',
                                                    'support_type_id',
                                                    'vehicle_type_choice',
                                                    'vehicle_id',
                                                    'remarks',
                                                    'status',
                                                    'replaces_reservation_id',
                                                ]);

        //日付2026-11-20 00:00:00　を　2026-11-20に直す
        $logReservationArray['date'] = $logReservationArray['date']->toDateString();

        $logDetailArray = array_merge($logReservationArray, $staffIds);
        return $logDetailArray;
    }

    private function getChangedValues(array $validated, Reservation $reservation): array{
        $staffIds = $reservation->staffAssignments()
                ->pluck('staff_id')
                ->filter()
                ->map(fn($id) => (int)$id)
                ->sort()
                ->values()
                ->all();
        $validatedStaffIds = collect($validated['staff_ids'] ?? [])
                ->map(fn($id) => (int)$id)
                ->sort()
                ->values()
                ->all();

        $stored = [
            'date'          => $reservation->date->toDateString(),
            'start_time'    => $reservation->start_time === null ? null : substr($reservation->start_time, 0, 5),
            'end_time'      => $reservation->end_time === null ? null : substr($reservation->end_time, 0, 5),
            'remarks'       => $reservation->remarks ?? '',
            'support_type_id'       => (int)$reservation->support_type_id,
            'vehicle_type_choice'   => $reservation->vehicle_type_choice,
            'staff_ids'             => $staffIds,
        ];
        $input = [
            'date'       => $validated['date'],
            'start_time' => $validated['start_time'] ?? null,
            'end_time'   => $validated['end_time'] ?? null,
            'remarks'    => $validated['remarks'] ?? '',
            'support_type_id'       => (int)$validated['support_type_id'],
            'vehicle_type_choice'   => $validated['vehicle_type_choice'],
            'staff_ids'             => $validatedStaffIds,
        ];

        $diffStore = collect($stored)->filter(fn($value, $key) => $value !== $input[$key]);
        $diffInput = collect($input)->only($diffStore->keys());

        $result = $diffStore->isNotEmpty() ? ['before' => $diffStore->all(), 'after' => $diffInput->all()] :[];
        return $result;
    }

    //web.phpのRoute::get('/')または('/?week=')から呼び出される。
    public function index(ReservationIndexRequest $request){
        // 表示する週の基準日（指定がなければ今日）
        $base  = $request->filled('week') ? Carbon::parse($request->week) : now();

        //上の行で実行したCarbonの時間を複製してから操作する
        //コピーしないと$baseが上書きされる
        $start  = $base->copy()->startOfWeek(Carbon::SUNDAY);   //週の日曜
        $end    = $base->copy()->endOfWeek(Carbon::SATURDAY);   //今週の土曜

        //予約の取得
        $reservations = $this->getReservations($start, $end);

        //シフトの取得
        $shiftDetails = $this->getShifts($start, $end);

        //メモの取得
        $memos = $this->getMemos($start, $end);

        return Inertia::render('Reservations/Index', [  //index.vueにデータを送る。
            'reservations' => $reservations,
            'shiftDetails' => $shiftDetails,
            'memos' => $memos,
            'weekStart' => $start->toDateString(),
            'prevWeek' => $start->copy()->subWeek()->toDateString(),
            'nextWeek' => $start->copy()->addWeek()->toDateString(),

            // 絞り込みの選択肢（論理削除されたものは SoftDeletes により自動で除外される）
            'vehicleOptions' => Vehicle::orderBy('id')->get(['id', 'name']),

            'formClients' => Client::orderBy('last_name_kana')->get(['id', 'last_name', 'last_name_kana']),
            'formStaff' => Staff::orderBy('id')->get(['id', 'name']),
            'formSupportTypes' => SupportType::orderBy('dispatch_priority')->get(['id', 'name']),
        ]);
    }

    //web.phpのRoute::get('/reservations/monthly')または('/reservations/monthly/?month=')から呼び出される。
    public function monthly(ReservationMonthRequest $request){
        // 表示する月の基準日（指定がなければ今日）
        $base  = $request->filled('month') ? Carbon::parse($request->month) : now();

        //上の行で実行したCarbonの時間を複製してから操作する
        //コピーしないと$baseが上書きされる
        $start  = $base->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY);   //今月の最初の日曜
        $end    = $base->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);     //今月の最後の土曜

        //予約の取得
        $reservations = $this->getReservations($start, $end);

        //シフトの取得
        $shiftDetails = $this->getShifts($start, $end);

        //メモの取得
        $memos = $this->getMemos($start, $end);

        return Inertia::render('Reservations/Monthly', [
            'reservations' => $reservations,
            'shiftDetails' => $shiftDetails,
            'memos' => $memos,
            'month' => $base->format('Y-m'),
            'prevMonth' => $base->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $base->copy()->addMonthNoOverflow()->format('Y-m'),
            'sundayList' => $this->getSundayList($start, $end),

            // 絞り込みの選択肢（論理削除されたものは SoftDeletes により自動で除外される）
            'vehicleOptions' => Vehicle::orderBy('id')->get(['id', 'name']),
        ]);
    }

    // PHP配列について
    // https://www.php.net/manual/ja/function.array-map.php
    public function store(ReservationStoreRequest $request, CurrentStaffService $service, AuditLogger $auditLogger){
        //予約担当者データを整形する。予約担当者はreservation_staffテーブルに保存する。
        //[1, 2]を[['staff_id' => 1], ['staff_id' => 2]]に変換する（未選択なら [['staff_id' => null]]）
        $validatedStaffIds = $request->validated()['staff_ids'] ?? [];
        $staffIds = $validatedStaffIds ? $validatedStaffIds : [null];

        $staffRows = $this->getStaffRows($staffIds);

        //予約担当者以外のデータはreservationモデルに保存する。
        $reservation = $request->safe()->except(['staff_ids']);

        //仮申請か承認済みか
        //管理者が登録した場合は直接承認済みにする。
        $loginStaff = $service->getLoginStaff();
        $status = $loginStaff?->role === 'admin' ? 'approved' : 'provisional';

        //予約データにフォームから送られないデータを追加する。
        //status, vehicle_id, vehicle_reassigned_flag
        $createValues = [
            'status' => $status,
            'vehicle_id' => null,
            'vehicle_reassigned_flag' => false
        ];
        $reservation = array_merge($reservation, $createValues);

        /**
         * 予約データと予約担当者データを一緒に登録する。
         * どちらかが失敗すると両方失敗にする。
         * https://readouble.com/laravel/13.x/ja/database.html
         *
         * function内から外部のデータを参照できないので、useで取り込む必要がある。
         */
        $storedReservation = DB::transaction(function() use ($reservation, $staffRows){
            $reservationModel = Reservation::create($reservation);
            $reservationModel->staffAssignments()->createMany ($staffRows);
            return $reservationModel;
        });

        //予約登録のログ出力
        $logDetailArray = $this->getReservationDetailLog($storedReservation->fresh());
        $auditLogger->log(action: 'create', staffId: Auth::id(), table: 'reservation', targetId: $storedReservation->id, detail: $logDetailArray, ip: $request->ip());

        return back();
    }

    public function update(ReservationUpdateRequest $request, Reservation $reservation, AuditLogger $auditLogger){
        $validated = $request->validated();
        $changedValues = $this->getChangedValues($validated, $reservation);
        if(!$changedValues) return back();

        $validatedStaffIds = $validated['staff_ids'] ?? [];
        $staffIds = $validatedStaffIds ? $validatedStaffIds : [null];

        $staffRows = $this->getStaffRows($staffIds);

        //予約担当者以外のデータを配列に書き出す。
        $updateResArray = $request->safe()->except(['staff_ids']);

        //管理者が変更したら承認済み、それ以外は仮登録に戻す（再承認が必要）
        $updateValues = [
            'status' => $this->getStatusByRole($request->user()->role),
        ];
        $updateResArray = array_merge($updateResArray, $updateValues);

        //車両の種類が変更されたら配車割り当てをクリアする⇒TODO:配車システムで割り当てしなおす
        if($updateResArray['vehicle_type_choice'] !== $reservation->vehicle_type_choice){
            $updateResArray['vehicle_id'] = null;
            $updateResArray['vehicle_reassigned_flag'] = false;
        }

        //予約更新ログの変更前のデータを取得
        $beforeLogDetailArray = $this->getReservationDetailLog($reservation);

        $updatedReservation = DB::transaction(function() use ($reservation, $updateResArray, $staffRows, $changedValues){
            $reservation->update($updateResArray);
            $reservation->staffAssignments()->delete();
            $reservation->staffAssignments()->createMany ($staffRows);

            $reservation->reservationChanges()
                        ->create([
                            'staff_id' => Auth::id(),
                            'change_type' => 'update',
                            'before_values' => $changedValues['before'],
                            'after_values' => $changedValues['after'],
                        ]);
            return $reservation;
        });

        //予約更新のログ出力
        $afterLogDetailArray = $this->getReservationDetailLog($updatedReservation->fresh());
        $auditLogger->log(action: 'update', staffId: Auth::id(), table: 'reservation', targetId: $reservation->id, detail: ['before' => $beforeLogDetailArray, 'after' => $afterLogDetailArray], ip: $request->ip());

        return back();
    }

    public function approve(ReservationApproveRequest $request, Reservation $reservation, AuditLogger $auditLogger){
        //承認画面は管理者しかアクセスできないので承認済みにする。
        $approveValues = [
            'status' => 'approved',
        ];
        $beforeStatus = $reservation->status;

        $reservation->update($approveValues);

        //予約承認のログ出力
        $auditLogger->log(action: 'approve', staffId: Auth::id(), table: 'reservation', targetId: $reservation->id, detail: ['before' => ['status' => $beforeStatus], 'after' => ['status' => 'approved']], ip: $request->ip());

        return back();
    }

    public function destroy(ReservationDestroyRequest $request, Reservation $reservation, AuditLogger $auditLogger){
        //予約削除ログの変更前のデータを取得
        $logDetailArray = $this->getReservationDetailLog($reservation);

        DB::transaction(function() use ($reservation){
            $reservation->staffAssignments()->delete();
            $reservation->delete();
        });

        //予約削除のログ出力
        $auditLogger->log(action: 'delete', staffId: Auth::id(), table: 'reservation', targetId: $reservation->id, detail: $logDetailArray, ip: $request->ip());

        return back();
    }

    public function cancel(ReservationCancelRequest $request, Reservation $reservation, AuditLogger $auditLogger){
        $validated = $request->validated();

        $vehicleId = $reservation->vehicle_id;

        $cancelValues = [
            'cancelled_at' => now(),
            'cancel_reason' => $validated['cancel_reason'] ?? null,
            'vehicle_id' => null,
            'vehicle_reassigned_flag' => false,
        ];

        $beforeLogDetailArray = $this->getReservationDetailLog($reservation);

        $cancelledReservation = DB::transaction(function() use ($reservation, $cancelValues, $vehicleId){
            $reservation->update($cancelValues);

            $reservation->reservationChanges()
                        ->create([
                            'staff_id' => Auth::id(),
                            'change_type' => 'cancel',
                            'before_values' => ['vehicle_id' => $vehicleId],
                            'after_values' => ['cancel_reason' => $cancelValues['cancel_reason']],
                        ]);
            return $reservation;
        });

        //予約更新のログ出力
        $afterLogDetailArray = $this->getReservationDetailLog($cancelledReservation->fresh());
        $auditLogger->log(action: 'cancel', staffId: Auth::id(), table: 'reservation', targetId: $reservation->id, detail: ['before' => $beforeLogDetailArray, 'after' => $afterLogDetailArray], ip: $request->ip());

        return back();
    }

    public function uncancel(ReservationUncancelRequest $request, Reservation $reservation, AuditLogger $auditLogger){
        $status = $this->getStatusByRole($request->user()->role);
        $uncancelValues = [
            'status' => $status,
            'cancelled_at' => null,
            'cancel_reason' => null,
        ];

        //予約更新ログの変更前のデータを取得
        $beforeLogDetailArray = $this->getReservationDetailLog($reservation);

        $uncancelReservation = DB::transaction(function() use ($reservation, $uncancelValues, $status){
            $reservation->update($uncancelValues);

            $reservation->reservationChanges()
                        ->create([
                            'staff_id' => Auth::id(),
                            'change_type' => 'uncancel',
                            'before_values' => [],
                            'after_values' => ['status' => $status],
                        ]);
            return $reservation;
        });

        //予約更新のログ出力
        $afterLogDetailArray = $this->getReservationDetailLog($uncancelReservation->fresh());
        $auditLogger->log(action: 'uncancel', staffId: Auth::id(), table: 'reservation', targetId: $reservation->id, detail: ['before' => $beforeLogDetailArray, 'after' => $afterLogDetailArray], ip: $request->ip());

        return back();
    }
}
