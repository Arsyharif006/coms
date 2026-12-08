<?php use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('movies', function(Blueprint $t){
   $t->id(); $t->string('title')->index(); $t->text('synopsis')->nullable();
   $t->string('genre',100); $t->integer('duration');
   $t->enum('age_rating',['SU','7+','13+','16+','18+'])->default('SU');
   $t->string('director')->nullable(); $t->date('release_date')->nullable();
   $t->string('poster')->nullable();
   $t->enum('status',['coming_soon','now_showing','ended'])->default('coming_soon')->index();
   $t->timestamps(); $t->softDeletes();
  });
 }
 public function down(): void { Schema::dropIfExists('movies'); }
};