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
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable();
        });

        foreach (['customers', 'products', 'sales', 'sale_items', 'debt_payments', 'expenses', 'cafe_settings'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable();
            });
        }

        $firstOwnerId = DB::table('users')->orderBy('id')->value('id');
        if ($firstOwnerId) {
            DB::table('users')->where('id', $firstOwnerId)->update(['tenant_id' => $firstOwnerId]);
            foreach (DB::table('users')->whereNull('tenant_id')->get(['id']) as $owner) {
                DB::table('users')->where('id', $owner->id)->update(['tenant_id' => $owner->id]);
            }
            foreach (['customers', 'products', 'sales', 'sale_items', 'debt_payments', 'expenses', 'cafe_settings'] as $tableName) {
                DB::table($tableName)->update(['tenant_id' => $firstOwnerId]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['cafe_settings', 'expenses', 'debt_payments', 'sale_items', 'sales', 'products', 'customers', 'users'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('tenant_id');
            });
        }
    }
};
