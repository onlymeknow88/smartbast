<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name');           // internal identifier e.g. "dashboard"
            $table->string('title');          // display label e.g. "Dashboard"
            $table->string('url')->nullable(); // route path or URL
            $table->string('icon')->nullable(); // icon name e.g. "IconDashboard"
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->integer('order')->default(0);
            $table->string('type')->default('demo'); // demo | vendor
            $table->string('group_label')->nullable();  // e.g. "Master Data"
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('menus')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
