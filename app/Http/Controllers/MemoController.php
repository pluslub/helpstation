<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Services\AuditLogger;
use App\Models\Memo;
use App\Http\Requests\MemoStoreRequest;
use App\Http\Requests\MemoUpdateRequest;
use App\Http\Requests\MemoDestroyRequest;

class MemoController extends Controller
{
    //ログ出力のためのデータを作成する。
    private function getMemoDetailLog(Memo $memo){
        $staffIdArray = $memo->staff()->pluck('staff_id')->filter()->values()->all();
        $staffIds = ['staff_ids' => $staffIdArray];

        $logMemoArray = $memo->only([   'date',
                                        'start_time',
                                        'end_time',
                                        'content',
                                        'created_by',
                                        'updated_by']);

        //日付2026-11-20 00:00:00　を　2026-11-20に直す
        $logMemoArray['date'] = $logMemoArray['date']->toDateString();

        $logDetailArray = array_merge($logMemoArray, $staffIds);
        return $logDetailArray;
    }

    public function store(MemoStoreRequest $request, AuditLogger $auditLogger){
        //担当者以外のデータはmemoモデルに保存する。
        $memo = $request->safe()->except(['staff_ids']);

        $staffIds = $request->validated()['staff_ids'] ?? [];

        //メモデータにフォームから送られないデータを追加する。
        $createValues = [
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ];
        $memo = array_merge($memo, $createValues);

        /**
         * メモデータとメモ担当者データを一緒に登録する。
         * どちらかが失敗すると両方失敗にする。
         * https://readouble.com/laravel/13.x/ja/database.html
         *
         * function内から外部のデータを参照できないので、useで取り込む必要がある。
         */
        $storedMemo = DB::transaction(function() use ($memo, $staffIds){
            $memoModel = Memo::create($memo);
            $memoModel->staff()->sync($staffIds);
            return $memoModel;
        });

        //メモ登録のログ出力
        $logDetailArray = $this->getMemoDetailLog($storedMemo->fresh());
        $auditLogger->log(action: 'create', staffId: Auth::id(), table: 'memo', targetId: $storedMemo->id, detail: $logDetailArray, ip: $request->ip());

        return back();
    }

    public function update(MemoUpdateRequest $request, Memo $memo, AuditLogger $auditLogger){
        //担当者以外のデータはmemoモデルに保存する。
        $updatedMemo = $request->safe()->except(['staff_ids']);

        $staffIds = $request->validated()['staff_ids'] ?? [];

        //メモデータにフォームから送られないデータを追加する。
        $createValues = [
            'updated_by' => Auth::id(),
        ];
        $updatedMemo = array_merge($updatedMemo, $createValues);

        $beforeLogDetailArray = $this->getMemoDetailLog($memo->fresh());
        /**
         * メモデータとメモ担当者データを一緒に登録する。
         * どちらかが失敗すると両方失敗にする。
         * https://readouble.com/laravel/13.x/ja/database.html
         *
         * function内から外部のデータを参照できないので、useで取り込む必要がある。
         */
        $storedMemo = DB::transaction(function() use ($memo, $updatedMemo, $staffIds){
            $memo->update($updatedMemo);
            $memo->staff()->sync($staffIds);
            return $memo;
        });

        //メモ変更のログ出力
        $afterLogDetailArray = $this->getMemoDetailLog($storedMemo->fresh());
        $auditLogger->log(action: 'update', staffId: Auth::id(), table: 'memo', targetId: $storedMemo->id, detail: ['before' => $beforeLogDetailArray, 'after' => $afterLogDetailArray], ip: $request->ip());

        return back();
    }

    public function destroy(MemoDestroyRequest $request, Memo $memo, AuditLogger $auditLogger){
        //メモ削除ログの変更前のデータを取得
        $logDetailArray = $this->getMemoDetailLog($memo);

        $memo->delete();

        //メモ削除のログ出力
        $auditLogger->log(action: 'delete', staffId: Auth::id(), table: 'memo', targetId: $memo->id, detail: $logDetailArray, ip: $request->ip());

        return back();
    }
}
