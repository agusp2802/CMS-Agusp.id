<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('phone', 30)->nullable();
                $table->string('password');
                $table->boolean('is_active')->default(true);
                $table->rememberToken();
                $table->timestamp('last_login_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('orders', 'customer_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->foreignId('customer_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
                $table->string('gateway_ref', 80)->nullable()->unique()->after('payment_proof');
                $table->string('gateway_token', 120)->nullable()->after('gateway_ref');
                $table->string('gateway_url')->nullable()->after('gateway_token');
                $table->string('gateway_status', 40)->nullable()->after('gateway_url');
                $table->json('gateway_payload')->nullable()->after('gateway_status');
            });
        }

        if (! Schema::hasColumn('settings', 'midtrans_enabled')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->boolean('manual_transfer_enabled')->default(true)->after('whatsapp_number');
                $table->boolean('midtrans_enabled')->default(false)->after('manual_transfer_enabled');
                $table->boolean('midtrans_production')->default(false)->after('midtrans_enabled');
                $table->string('midtrans_merchant_id', 40)->nullable()->after('midtrans_production');
                $table->string('midtrans_client_key', 120)->nullable()->after('midtrans_merchant_id');
                $table->text('midtrans_server_key')->nullable()->after('midtrans_client_key'); // terenkripsi
            });
        }
    }

    public function down(): void
    {
        Schema::table('settings', fn (Blueprint $t) => $t->dropColumn(['manual_transfer_enabled', 'midtrans_enabled', 'midtrans_production', 'midtrans_merchant_id', 'midtrans_client_key', 'midtrans_server_key']));
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('customer_id');
            $t->dropColumn(['gateway_ref', 'gateway_token', 'gateway_url', 'gateway_status', 'gateway_payload']);
        });
        Schema::dropIfExists('customers');
    }
};
