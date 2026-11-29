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
        Schema::table('operator_profiles', function (Blueprint $table) {
            $table->boolean('email_lead_alerts')->default(true);
        });

        foreach (['vending_requests', 'coffee_service_requests'] as $leads) {
            Schema::table($leads, function (Blueprint $table) {
                $table->timestamp('operator_email_notified_at')->nullable();
            });
        }

        Schema::table('lead_refunds', function (Blueprint $table) {
            $table->timestamp('failure_notified_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operator_profiles', function (Blueprint $table) {
            $table->dropColumn('email_lead_alerts');
        });

        foreach (['vending_requests', 'coffee_service_requests'] as $leads) {
            Schema::table($leads, function (Blueprint $table) {
                $table->dropColumn('operator_email_notified_at');
            });
        }

        Schema::table('lead_refunds', function (Blueprint $table) {
            $table->dropColumn('failure_notified_at');
        });
    }
};
