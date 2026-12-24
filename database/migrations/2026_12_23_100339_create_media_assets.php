<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->string('path')->unique();
            $table->string('filename');
            $table->string('title');
            $table->string('kind');
            $table->unsignedBigInteger('bytes');
            $table->string('dimensions')->nullable();
            $table->text('alt')->nullable();
            $table->text('caption')->nullable();
            $table->boolean('archived')->default(false);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_assets');
    }
};
