<?php use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('inventory_categories', function(Blueprint $t){
   $t->id(); $t->string('name')->unique(); $t->text('description')->nullable(); $t->timestamps();
  });
  Schema::create('inventory_items', function(Blueprint $t){
   $t->id(); $t->string('item_code',20)->unique(); $t->string('item_name')->index();
   $t->foreignId('inventory_category_id')->nullable()->constrained()->nullOnDelete();
   $t->string('unit',20)->default('Pcs');
   $t->integer('current_stock')->default(0); $t->integer('minimum_stock')->default(0);
   $t->text('description')->nullable(); $t->timestamps(); $t->softDeletes();
  });
  Schema::create('stock_transactions', function(Blueprint $t){
   $t->id(); $t->string('transaction_code',30)->unique();
   $t->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
   $t->enum('transaction_type',['stock_in','stock_out'])->index();
   $t->integer('quantity'); $t->integer('stock_before'); $t->integer('stock_after');
   $t->date('transaction_date')->index(); $t->text('notes')->nullable();
   $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
   $t->timestamps(); $t->index('inventory_item_id');
  });
 }
 public function down(): void { Schema::dropIfExists('stock_transactions'); Schema::dropIfExists('inventory_items'); Schema::dropIfExists('inventory_categories'); }
};