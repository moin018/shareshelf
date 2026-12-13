<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 120);
            $table->text('description');
            $table->string('item_condition', 20)->default('good');
            $table->string('photo_path')->nullable();
            $table->boolean('is_available')->default(true);
            $table->boolean('is_hidden')->default(false); // set by an admin after moderation
            $table->timestamps();

            $table->index(['is_hidden', 'is_available']);
            $table->index('title');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
