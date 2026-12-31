<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One word for each day. Without it nobody can tell any more who a visitor was, not even this shop.
        Schema::create('ext_bxvisits_salts', function (Blueprint $table) {
            $table->date('day')->primary();
            $table->string('salt', 64);
        });
        Schema::create('ext_bxvisits_visits', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            // Only for the day itself, then emptied.
            $table->char('who', 24)->nullable();
            $table->boolean('fresh')->default(true);
            $table->string('kind', 12);
            $table->string('source', 80);
            $table->string('medium', 60)->nullable();
            $table->string('campaign', 80)->nullable();
            $table->string('landing', 190);
            $table->string('leaving', 190);
            $table->char('country', 2)->nullable();
            $table->string('device', 10);
            $table->string('browser', 24);
            $table->string('system', 24);
            $table->string('language', 8)->nullable();
            $table->unsignedSmallInteger('pages')->default(0);
            $table->unsignedInteger('seconds')->default(0);
            $table->unsignedTinyInteger('step')->default(0);
            $table->boolean('joined')->default(false);
            $table->dateTime('started_at');
            $table->dateTime('last_at');
            $table->index(['day', 'who']);
            $table->index('last_at');
        });
        Schema::create('ext_bxvisits_pages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('visit_id')->index();
            $table->date('day');
            $table->string('path', 190);
            $table->unsignedSmallInteger('seconds')->default(0);
            $table->index(['day', 'path']);
        });
        Schema::create('ext_bxvisits_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('order_id')->primary();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('visit_id')->nullable()->index();
            $table->string('kind', 12);
            $table->string('source', 80);
            $table->string('medium', 60)->nullable();
            $table->string('campaign', 80)->nullable();
            $table->string('landing', 190)->nullable();
            $table->char('country', 2)->nullable();
            $table->string('device', 10)->nullable();
            $table->boolean('told')->default(false);
            $table->dateTime('at')->index();
        });
        Schema::create('ext_bxvisits_days', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('what', 12);
            $table->string('name', 150);
            $table->string('extra', 190)->nullable();
            $table->unsignedInteger('many')->default(1);
            $table->unique(['what', 'day', 'name']);
        });
        Schema::create('ext_bxvisits_tags', function (Blueprint $table) {
            $table->string('name', 20)->primary();
            $table->boolean('is_on')->default(false);
            $table->boolean('asks')->default(true);
            $table->json('data');
            $table->timestamps();
        });
        // What somebody allowed, to be able to show it. Not who.
        Schema::create('ext_bxvisits_says', function (Blueprint $table) {
            $table->char('id', 20)->primary();
            $table->string('groups', 60);
            $table->char('asked', 8);
            $table->dateTime('at')->index();
        });
    }

    public function down(): void
    {
        foreach (['says', 'tags', 'days', 'orders', 'pages', 'visits', 'salts'] as $one) {
            Schema::dropIfExists("ext_bxvisits_$one");
        }
    }
};
