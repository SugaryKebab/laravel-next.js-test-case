<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->enum('base_currency', ['TRY', 'USD', 'EUR'])->default('TRY');
            $table->enum('target_currency', ['TRY', 'USD', 'EUR']);
            $table->decimal('rate', 14, 6);
            $table->date('rate_date');
            $table->timestamp('fetched_at')->useCurrent();

            $table->unique(['base_currency', 'target_currency', 'rate_date'], 'uniq_rate_per_day');
            $table->index('rate_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
