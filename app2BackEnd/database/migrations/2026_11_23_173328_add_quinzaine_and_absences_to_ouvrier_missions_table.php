<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ouvrier_missions', function (Blueprint $table) {
            $table->decimal('days_absent', 5, 2)->default(0)->after('quantity');
            $table->decimal('daily_rate', 15, 2)->nullable()->after('unit_price');
            $table->boolean('is_recurring_15j')->default(false)->after('total_amount');
            $table->unsignedInteger('cycle_number')->default(1)->after('is_recurring_15j');
        });
    }

    public function down(): void
    {
        Schema::table('ouvrier_missions', function (Blueprint $table) {
            $table->dropColumn(['days_absent', 'daily_rate', 'is_recurring_15j', 'cycle_number']);
        });
    }
};
