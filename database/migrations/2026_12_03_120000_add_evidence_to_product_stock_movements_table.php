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
        Schema::table('product_stock_movements', function (Blueprint $table) {
            // A photo of the spoilage or damage behind a removal, as proof of
            // why stock left the shelf. Base64 in the database for the same
            // reason as expense receipts: the services' disks are neither shared
            // nor kept. Nullable, since only a removal by hand needs one and
            // removals filed before it was asked have none.
            $table->longText('evidence')->nullable();
            $table->string('evidence_mime')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_stock_movements', function (Blueprint $table) {
            $table->dropColumn(['evidence', 'evidence_mime']);
        });
    }
};
