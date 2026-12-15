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
        Schema::create('reservation_change', function (Blueprint $table) {
            $table->id();
            $table->foreignId("reservation_id")->constrained('reservation')->cascadeOnDelete();
            $table->foreignId("staff_id")->constrained('staff');
            $table->enum('change_type', ['update', 'cancel']);
            $table->json('before_values');
            $table->json('after_values');
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservation_change');
    }
};
