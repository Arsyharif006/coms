<?php use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('ticket_sales', function(Blueprint $t){
   $t->id();
   $t->string('transaction_code',30)->unique();
   $t->foreignId('showtime_id')->constrained()->restrictOnDelete();
   $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
   $t->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
   $t->string('customer_name')->nullable();
   $t->integer('total_seats'); $t->decimal('total_amount',12,2);
   $t->enum('payment_method',['Cash','Debit','Other'])->default('Cash');
   $t->enum('status',['pending','paid','cancelled'])->default('paid')->index();
   $t->json('seats_snapshot')->nullable();
   $t->timestamp('paid_at')->nullable(); $t->timestamp('cancelled_at')->nullable();
   $t->text('notes')->nullable(); $t->timestamps();
   $t->index(['showtime_id','user_id','created_at']);
  });
  Schema::create('ticket_details', function(Blueprint $t){
   $t->id();
   $t->foreignId('ticket_sale_id')->constrained('ticket_sales')->cascadeOnDelete();
   $t->foreignId('showtime_id')->constrained()->cascadeOnDelete();
   $t->foreignId('seat_id')->constrained()->restrictOnDelete();
   $t->string('ticket_code',30)->unique();
   $t->decimal('price',10,2);
   $t->enum('status',['valid','used','cancelled'])->default('valid');
   $t->timestamps();
   $t->unique(['showtime_id','seat_id']); // ANTI DOUBLE BOOKING
   $t->index('ticket_sale_id');
  });
 }
 public function down(): void { Schema::dropIfExists('ticket_details'); Schema::dropIfExists('ticket_sales'); }
};