<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->string('stage')->default('acquisition'); // 'acquisition' or 'editorial'
            $table->string('key');
            $table->string('label');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['stage', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_checklist_items');
    }
};

