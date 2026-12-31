<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The books of a shop (App\Support\Accounts\Books): accounts, entries with their lines, and the costs that come back every month */
return new class extends Migration
{
    public function up(): void
    {
        $make = fn (string $name, Closure $columns) => Schema::hasTable($name) || Schema::create($name, function (Blueprint $table) use ($columns) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();   // SaaS: owning shop
            $columns($table);
            $table->timestamps();
        });

        // one row per shop: when its books were opened and with what
        $make('ledger_books', function (Blueprint $table) {
            $table->unique('tenant_id');
            $table->timestamp('opened_at')->nullable();
            $table->json('opening')->nullable();
        });
        $make('ledger_accounts', function (Blueprint $table) {
            $table->string('key', 40)->nullable();                 // the ready-made ones; null = added by the shop
            $table->string('code', 10)->nullable();
            $table->string('name', 100)->nullable();
            $table->enum('type', ['asset', 'liability', 'equity', 'income', 'expense'])->nullable();
            $table->boolean('is_money')->default(false);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->unique(['tenant_id', 'key']);
        });
        $make('ledger_entries', function (Blueprint $table) {
            $table->date('date')->nullable();
            $table->string('kind', 30)->nullable();
            $table->string('source', 60)->nullable();              // what it follows, e.g. "order:12"; null = written by a person
            $table->string('person', 150)->nullable();
            $table->string('memo', 500)->nullable();
            $table->decimal('amount', 14, 2)->default(0);
            $table->unsignedBigInteger('undo_of')->nullable();
            $table->unsignedBigInteger('undone_by')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->index(['tenant_id', 'source']);
            $table->index(['tenant_id', 'date']);
        });
        $make('ledger_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('entry_id')->nullable()->index();
            $table->unsignedBigInteger('account_id')->nullable();
            $table->string('party', 40)->nullable();               // whose due it is: "order:12", "supplier:3"
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->index(['tenant_id', 'account_id', 'party']);
        });
        $make('monthly_costs', function (Blueprint $table) {
            $table->index('tenant_id');
            $table->unsignedBigInteger('account_id')->nullable();
            $table->string('name', 100)->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->unsignedTinyInteger('day')->nullable();
            $table->string('last_month', 7)->nullable();           // the last month it was written down for, "2026-12"
            $table->unsignedBigInteger('last_entry_id')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
        });
    }

    public function down(): void
    {
        foreach (['monthly_costs', 'ledger_lines', 'ledger_entries', 'ledger_accounts', 'ledger_books'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
