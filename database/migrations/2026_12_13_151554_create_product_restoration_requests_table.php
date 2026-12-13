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
        Schema::create('product_restoration_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->text('request_letter');
            $table->text('restoration_terms');
            $table->string('status')->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('restoration_terms_accepted_at');
            $table->foreignId('restoration_terms_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('restoration_terms_updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_restoration_requests');

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('restoration_terms_updated_by');
            $table->dropColumn('restoration_terms_updated_at');
            $table->timestamp('restoration_terms_accepted_at')->nullable();
        });
    }
};
