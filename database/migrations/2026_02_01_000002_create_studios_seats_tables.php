<?php use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('studios', function(Blueprint $t){
   $t->id(); $t->string('name')->unique(); $t->enum('studio_type',['Regular','VIP','IMAX','Premiere','Dolby'])->default('Regular');
   $t->integer('capacity')->default(0); $t->text('description')->nullable();
   $t->enum('status',['active','inactive'])->default('active'); $t->timestamps(); $t->softDeletes();
  });
  Schema::create('seats', function(Blueprint $t){
   $t->id(); $t->foreignId('studio_id')->constrained()->onDelete('cascade');
   $t->string('row',2); $t->integer('seat_number'); $t->string('seat_code',10);
   $t->boolean('is_active')->default(true); $t->timestamps();
   $t->unique(['studio_id','seat_code']); $t->index('studio_id');
  });
 }
 public function down(): void { Schema::dropIfExists('seats'); Schema::dropIfExists('studios'); }
};