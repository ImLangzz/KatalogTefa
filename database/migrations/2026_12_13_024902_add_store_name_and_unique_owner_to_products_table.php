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
        Schema::table('products', function (Blueprint $table) {
            $table->string('store_name')->nullable()->after('user_id');
        });

        DB::table('products')
            ->whereNull('store_name')
            ->orderBy('id')
            ->chunkById(100, function ($products): void {
                foreach ($products as $product) {
                    $storeName = DB::table('license_applications')
                        ->where('user_id', $product->user_id)
                        ->where('status', 'approved')
                        ->orderByDesc('reviewed_at')
                        ->value('business_name');

                    DB::table('products')
                        ->where('id', $product->id)
                        ->update([
                            'store_name' => $storeName
                                ?? DB::table('users')->where('id', $product->user_id)->value('name')
                                ?? 'Toko TEFA',
                        ]);
                }
            });

        Schema::table('products', function (Blueprint $table) {
            $table->unique('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique('products_user_id_unique');
            $table->dropColumn('store_name');
        });
    }
};
