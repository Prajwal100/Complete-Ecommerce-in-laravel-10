<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v1.1 fixes:
 * - money columns become DECIMAL(10,2) instead of FLOAT (no rounding drift)
 * - carts remember the chosen product size (issue #75)
 * - coupons get an optional expiry date and usage limit
 * - orders keep the PayPal order/capture ids so a payment can be tied to
 *   exactly one order and the return URL is idempotent
 * - settings: footer credit switch and the optional Nepvox "Listen" button
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->change();
            $table->decimal('amount', 10, 2)->change();
            $table->string('size', 20)->nullable()->after('product_id');
        });

        Schema::table('wishlists', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->change();
            $table->decimal('amount', 10, 2)->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('sub_total', 10, 2)->change();
            $table->decimal('coupon', 10, 2)->nullable()->change();
            $table->decimal('total_amount', 10, 2)->change();
            $table->decimal('shipping_charge', 10, 2)->default(0)->after('shipping_id');
            $table->unsignedBigInteger('coupon_id')->nullable()->after('coupon');
            $table->string('paypal_order_id')->nullable()->unique()->after('payment_status');
            $table->string('paypal_capture_id')->nullable()->after('paypal_order_id');
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('status');
            $table->unsignedInteger('max_uses')->nullable()->after('expires_at');
            $table->unsignedInteger('times_used')->default(0)->after('max_uses');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('show_powered_by')->default(true);
            $table->boolean('listen_button_enabled')->default(false);
            $table->text('nepvox_api_key')->nullable();
            $table->string('nepvox_voice_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['show_powered_by', 'listen_button_enabled', 'nepvox_api_key', 'nepvox_voice_id']);
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['expires_at', 'max_uses', 'times_used']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['paypal_order_id']);
            $table->dropColumn(['shipping_charge', 'coupon_id', 'paypal_order_id', 'paypal_capture_id']);
            $table->float('sub_total')->change();
            $table->float('coupon')->nullable()->change();
            $table->float('total_amount')->change();
        });

        Schema::table('wishlists', function (Blueprint $table) {
            $table->float('price')->change();
            $table->float('amount')->change();
        });

        Schema::table('carts', function (Blueprint $table) {
            $table->dropColumn('size');
            $table->float('price')->change();
            $table->float('amount')->change();
        });
    }
};
