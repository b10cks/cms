<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Billing moves from LemonSqueezy to Stripe Managed Payments. No paying
 * LemonSqueezy subscription existed, so the LemonSqueezy columns go instead of
 * living next to the Stripe ones.
 *
 * Plans sell through one Stripe price per interval. A subscription keeps its
 * Stripe ids and the open checkout session of a pending purchase; the old
 * `attributes` dump of the provider payload was never read and is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['ls_product_id', 'ls_variant_id', 'ls_variant_id_yearly']);
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->string('stripe_price_id')->nullable()->charset('ascii')->after('quotas');
            $table->string('stripe_price_id_yearly')->nullable()->charset('ascii')->after('stripe_price_id');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropUnique(['lemon_squeezy_id']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'lemon_squeezy_id',
                'ls_customer_id',
                'billing_portal_url',
                'variant_id',
                'product_id',
                'attributes',
            ]);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('stripe_subscription_id')->nullable()->unique()->charset('ascii')->after('name');
            $table->string('stripe_customer_id')->nullable()->index()->charset('ascii')->after('stripe_subscription_id');
            $table->string('stripe_price_id')->nullable()->charset('ascii')->after('stripe_customer_id');
            $table->string('stripe_checkout_session_id')->nullable()->charset('ascii')->after('stripe_price_id');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropUnique(['stripe_subscription_id']);
            $table->dropIndex(['stripe_customer_id']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'stripe_subscription_id',
                'stripe_customer_id',
                'stripe_price_id',
                'stripe_checkout_session_id',
            ]);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('lemon_squeezy_id')->nullable()->unique()->after('name');
            $table->string('ls_customer_id')->nullable()->after('lemon_squeezy_id');
            $table->string('billing_portal_url', 1000)->nullable()->after('ls_customer_id');
            $table->string('variant_id')->default('')->after('status');
            $table->string('product_id')->default('')->after('variant_id');
            $table->json('attributes')->nullable();
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['stripe_price_id', 'stripe_price_id_yearly']);
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->string('ls_product_id')->nullable();
            $table->string('ls_variant_id')->nullable();
            $table->string('ls_variant_id_yearly')->nullable()->charset('ascii');
        });
    }
};
