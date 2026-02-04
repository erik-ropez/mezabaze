<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->index();
            $table->unsignedInteger('downloaded_pages')->default(0);
            $table->unsignedInteger('total_pages')->default(0);
            $table->string('next_page_url')->nullable();
            $table->timestamps();
        });

        Schema::create('entities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('identifier')->unique();
            $table->timestamps();
        });

        Schema::create('phone_numbers', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->timestamps();
        });

        Schema::create('emails', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->timestamps();
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->string('address')->unique();
            $table->timestamps();
        });

        Schema::create('cadastres', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('identifier')->unique();
            $table->date('inventory_at')->nullable();
            $table->timestamps();
        });

        Schema::create('entity_phone_numbers', function (Blueprint $table) {
            $table->unsignedBigInteger('entity_id');
            $table->unsignedBigInteger('phone_number_id');
            $table->string('type')->nullable();
            $table->index(['entity_id', 'phone_number_id']);
        });

        Schema::create('entity_emails', function (Blueprint $table) {
            $table->unsignedBigInteger('entity_id');
            $table->unsignedBigInteger('email_id');
            $table->string('type')->nullable();
            $table->index(['entity_id', 'email_id']);
        });

        Schema::create('entity_addresses', function (Blueprint $table) {
            $table->unsignedBigInteger('entity_id');
            $table->unsignedBigInteger('address_id');
            $table->string('type')->nullable();
            $table->index(['entity_id', 'address_id']);
        });

        Schema::create('entity_cadastres', function (Blueprint $table) {
            $table->unsignedBigInteger('entity_id');
            $table->unsignedBigInteger('cadastre_id');
            $table->index(['entity_id', 'cadastre_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entity_cadastres');
        Schema::dropIfExists('entity_addresses');
        Schema::dropIfExists('entity_emails');
        Schema::dropIfExists('entity_phone_numbers');
        Schema::dropIfExists('cadastres');
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('emails');
        Schema::dropIfExists('phone_numbers');
        Schema::dropIfExists('entity');
        Schema::dropIfExists('dates');
    }
};
