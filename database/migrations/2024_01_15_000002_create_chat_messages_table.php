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
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->string('id', 255)->primary();
            $table->string('session_id', 255)->notNull();
            $table->text('content')->notNull();
            $table->enum('sender', ['patient', 'doctor', 'ai'])->notNull();
            $table->timestamp('timestamp')->useCurrent();
            $table->string('language', 10)->nullable();
            $table->timestamps();
            
            $table->foreign('session_id')->references('id')->on('chat_sessions')->onDelete('cascade');
            $table->index(['session_id', 'timestamp']);
            $table->index(['sender', 'timestamp']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};