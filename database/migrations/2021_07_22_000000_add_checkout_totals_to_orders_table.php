<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCheckoutTotalsToOrdersTable extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('grand_total', 12, 2)->nullable();
            $table->decimal('coupon_amount', 12, 2)->default(0);
            $table->string('coupon_code')->nullable();
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['grand_total', 'coupon_amount', 'coupon_code']);
        });
    }
}
