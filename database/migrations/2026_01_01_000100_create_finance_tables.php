<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * All money is stored as integer cents to avoid floating point rounding errors.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('currency', 3)->default('EUR');
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('type', 20); // cash | bank | savings | credit
            $table->bigInteger('opening_balance')->default(0);
            $table->boolean('archived')->default(false);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('type', 10); // income | expense
            $table->string('color', 7)->default('#64748b');
            $table->timestamps();
            $table->unique(['user_id', 'name', 'type']);
        });

        Schema::create('recurring_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10); // income | expense
            $table->bigInteger('amount');
            $table->string('description', 120);
            $table->string('frequency', 10); // daily | weekly | monthly | yearly
            $table->unsignedSmallInteger('interval')->default(1);
            $table->date('next_date');
            $table->unsignedTinyInteger('anchor_day')->nullable(); // monthly/yearly: original day of month
            $table->date('end_date')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recurring_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 12); // income | expense | transfer_in | transfer_out
            $table->bigInteger('amount'); // always positive; type gives the direction
            $table->date('date');
            $table->string('description', 160);
            $table->text('notes')->nullable();
            $table->uuid('transfer_id')->nullable()->index();
            $table->string('import_hash', 40)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'date']);
            $table->unique(['account_id', 'import_hash']);
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount'); // monthly limit
            $table->timestamps();
            $table->unique(['user_id', 'category_id']);
        });

        Schema::create('savings_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->bigInteger('target_amount');
            $table->bigInteger('saved_amount')->default(0);
            $table->date('target_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_goals');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('recurring_rules');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('accounts');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('currency'));
    }
};
