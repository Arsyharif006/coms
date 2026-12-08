<?php use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('asset_categories', function(Blueprint $t){
   $t->id(); $t->string('name')->unique(); $t->text('description')->nullable(); $t->timestamps();
  });
  Schema::create('assets', function(Blueprint $t){
   $t->id(); $t->string('asset_code',20)->unique(); $t->string('asset_name');
   $t->foreignId('asset_category_id')->nullable()->constrained()->nullOnDelete();
   $t->string('location',100)->nullable(); $t->date('purchase_date')->nullable();
   $t->enum('condition',['good','fair','poor','damaged'])->default('good')->index();
   $t->enum('status',['available','in_use','under_maintenance','broken'])->default('available')->index();
   $t->text('description')->nullable(); $t->string('image')->nullable();
   $t->timestamps(); $t->softDeletes();
   $t->index('asset_category_id');
  });
 }
 public function down(): void { Schema::dropIfExists('assets'); Schema::dropIfExists('asset_categories'); }
};