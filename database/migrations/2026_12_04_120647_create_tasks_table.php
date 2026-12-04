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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->NullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->NullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status')->default(\App\Enum\TaskStatus::Todo->value);
            $table->string('priority')->default(\App\Enum\TaskPriority::Low->value);
            $table->date('due_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
