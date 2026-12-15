<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reservation_change', function (Blueprint $table) {
            $table->enum('change_type', ['update', 'cancel', 'uncancel'])->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservation_change', function (Blueprint $table) {
            // $table->enum('change_type', ['update', 'cancel'])->change();
            // uncancel の行がすでにある状態でrollbackすると、エラーが発生する
        });
    }
};
