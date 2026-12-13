<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->longText('description')->nullable();
            $table->string('type', 40)->default('file'); // file, template, ebook, course, source-code, lainnya
            $table->unsignedInteger('price')->default(0);
            $table->unsignedInteger('sale_price')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('file_path')->nullable();      // disimpan di disk privat
            $table->string('file_name')->nullable();
            $table->string('delivery_url')->nullable();   // alternatif: tautan unduhan eksternal
            $table->string('demo_url')->nullable();
            $table->json('features')->nullable();
            $table->string('version', 30)->nullable();
            $table->string('status', 20)->default('draft'); // draft, published
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sales_count')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('buyer_phone', 30)->nullable();
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('pending'); // pending, awaiting_review, paid, cancelled
            $table->string('payment_method', 40)->default('manual_transfer');
            $table->string('payment_proof')->nullable();
            $table->text('buyer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->string('download_token', 64)->unique();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
    }
};
