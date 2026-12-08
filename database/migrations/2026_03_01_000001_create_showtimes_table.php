<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('showtimes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('movie_id')->constrained()->restrictOnDelete();
            $t->foreignId('studio_id')->constrained()->restrictOnDelete();
            $t->date('showtime_date')->index();
            $t->time('start_time');
            $t->time('end_time');
            $t->decimal('ticket_price', 10, 2);
            $t->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled')->index();
            $t->timestamps();
            $t->index(['studio_id', 'showtime_date', 'start_time']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('showtimes');
    }
};
