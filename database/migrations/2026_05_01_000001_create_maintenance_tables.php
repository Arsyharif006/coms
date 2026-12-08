<?php use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('maintenance_reports', function(Blueprint $t){
   $t->id(); $t->string('report_code',30)->unique();
   $t->foreignId('asset_id')->constrained()->restrictOnDelete();
   $t->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
   $t->date('report_date')->index(); $t->text('problem_description');
   $t->string('attachment')->nullable();
   $t->enum('priority',['low','medium','high','critical'])->default('medium')->index();
   $t->enum('status',['pending','assigned','in_progress','completed','cancelled'])->default('pending')->index();
   $t->timestamps();
  });
  Schema::create('maintenance_tasks', function(Blueprint $t){
   $t->id(); $t->string('task_code',30)->unique();
   $t->foreignId('report_id')->constrained('maintenance_reports')->restrictOnDelete();
   $t->foreignId('assigned_employee_id')->nullable()->constrained('employees')->nullOnDelete();
   $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
   $t->date('assigned_date'); $t->date('due_date')->nullable();
   $t->enum('task_status',['pending','in_progress','completed','cancelled'])->default('pending')->index();
   $t->enum('priority',['low','medium','high','critical'])->default('medium');
   $t->text('notes')->nullable(); $t->timestamp('started_at')->nullable(); $t->timestamp('completed_at')->nullable();
   $t->timestamps();
  });
  Schema::create('maintenance_history', function(Blueprint $t){
   $t->id();
   $t->foreignId('asset_id')->constrained()->restrictOnDelete();
   $t->foreignId('report_id')->constrained('maintenance_reports')->restrictOnDelete();
   $t->foreignId('task_id')->nullable()->constrained('maintenance_tasks')->nullOnDelete();
   $t->foreignId('technician_employee_id')->nullable()->constrained('employees')->nullOnDelete();
   $t->foreignId('action_by')->nullable()->constrained('users')->nullOnDelete();
   $t->date('action_date'); $t->text('action_description');
   $t->enum('result_condition',['good','fair','poor','damaged'])->nullable();
   $t->enum('result_status',['available','in_use','under_maintenance','broken'])->nullable();
   $t->string('attachment')->nullable(); $t->timestamps();
  });
 }
 public function down(): void { Schema::dropIfExists('maintenance_history'); Schema::dropIfExists('maintenance_tasks'); Schema::dropIfExists('maintenance_reports'); }
};