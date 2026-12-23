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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Nullable so a transaction can stay uncategorized if its category is removed.
            $table->foreignId('finance_category_id')->nullable()->constrained()->nullOnDelete();
            // Values: income, expense (validated through App\Enums\TransactionType).
            $table->string('type', 20);
            $table->decimal('amount', 15, 2);
            $table->date('occurred_on');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'occurred_on']);
            $table->index(['user_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
