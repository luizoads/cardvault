<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_before', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->string('reference_type', 40)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(
                ['type', 'reference_type', 'reference_id'],
                'wallet_transactions_reference_unique',
            );
            $table->index(['wallet_id', 'created_at', 'id']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE wallet_transactions ADD CONSTRAINT wallet_transactions_type_check CHECK (type IN ('signup_bonus', 'booster_purchase', 'card_sale', 'admin_adjustment'))");
            DB::statement('ALTER TABLE wallet_transactions ADD CONSTRAINT wallet_transactions_amount_nonzero CHECK (amount <> 0)');
            DB::statement('ALTER TABLE wallet_transactions ADD CONSTRAINT wallet_transactions_balances_nonnegative CHECK (balance_before >= 0 AND balance_after >= 0)');
            DB::statement('ALTER TABLE wallet_transactions ADD CONSTRAINT wallet_transactions_balance_consistency_check CHECK (balance_after = balance_before + amount)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
