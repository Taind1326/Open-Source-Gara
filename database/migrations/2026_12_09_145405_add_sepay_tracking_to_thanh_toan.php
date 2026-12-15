
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('THANHTOAN', function (Blueprint $table) {
            $table->string('SePayTransactionId', 36)
                ->nullable();

            $table->unique(
                'SePayTransactionId',
                'uq_thanhtoan_sepay_transaction_id'
            );

            $table->string('SePayReferenceNumber', 100)
                ->nullable();

            $table->dateTime('SePayTransactionDate')
                ->nullable();
        });

        Schema::create('SEPAY_SYNC_STATE', function (Blueprint $table) {
            $table->unsignedTinyInteger('Id')->primary();

            $table->string('LastTransactionId', 36)->nullable();

            $table->dateTime('UpdatedAt')->nullable();
        });

        DB::table('SEPAY_SYNC_STATE')->insert([
            'Id' => 1,
            'LastTransactionId' => null,
            'UpdatedAt' => null,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('SEPAY_SYNC_STATE');

        Schema::table('THANHTOAN', function (Blueprint $table) {
            $table->dropUnique(
                'uq_thanhtoan_sepay_transaction_id'
            );

            $table->dropColumn([
                'SePayTransactionId',
                'SePayReferenceNumber',
                'SePayTransactionDate',
            ]);
        });
    }
};
