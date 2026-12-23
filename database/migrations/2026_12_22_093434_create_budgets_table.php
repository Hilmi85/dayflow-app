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
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Null means an overall budget that covers every category.
            $table->foreignId('finance_category_id')->nullable()->constrained()->nullOnDelete();
            $table->date('period_start');
            $table->decimal('amount', 15, 2);
            $table->timestamps();

            // One budget per owner/category/period is enforced in application validation,
            // because MySQL unique indexes treat multiple NULL categories as distinct rows.
            $table->index(['user_id', 'period_start']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
