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
        Schema::create('streaming_incomes', function (Blueprint $table): void {
            $table->id();
            $table->enum('platform', ['saweria', 'sociabuzz']);
            $table->string('external_id', 100)->nullable();
            $table->dateTime('transaction_date');
            $table->string('donor_name', 150)->nullable();
            $table->bigInteger('gross_amount');
            $table->bigInteger('fee_amount')->default(0);
            $table->bigInteger('amount');
            $table->string('currency', 10)->default('IDR');
            $table->text('note')->nullable();
            $table->string('source_hash', 64)->unique();
            $table->timestamps();

            $table->index(['platform', 'transaction_date']);
            $table->index('transaction_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('streaming_incomes');
    }
};
