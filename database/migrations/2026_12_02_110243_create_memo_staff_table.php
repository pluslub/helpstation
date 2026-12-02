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
        Schema::create('memo_staff', function (Blueprint $table) {
            $table->foreignId("memo_id")->constrained('memo')->cascadeOnDelete();
            $table->foreignId("staff_id")->constrained('staff');

            $table->unique(['memo_id', 'staff_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('memo_staff');
    }
};
