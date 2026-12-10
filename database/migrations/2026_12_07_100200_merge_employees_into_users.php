<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add HR & Payroll columns to users, and allow staff without ERP login
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->foreignId('role_id')->nullable()->change();

            $table->boolean('can_login')->default(true)->after('is_active');
            $table->string('employee_code', 30)->nullable()->unique()->after('can_login');
            $table->string('designation', 100)->nullable()->after('employee_code');
            $table->string('department', 100)->nullable()->after('designation');
            $table->date('joining_date')->nullable()->after('department');
            $table->string('salary_type', 20)->default('monthly')->after('joining_date');
            $table->decimal('basic_salary', 12, 2)->default(0)->after('salary_type');
            $table->decimal('hra', 12, 2)->default(0)->after('basic_salary');
            $table->decimal('conveyance_allowance', 12, 2)->default(0)->after('hra');
            $table->decimal('other_allowance', 12, 2)->default(0)->after('conveyance_allowance');
            $table->decimal('overtime_hourly_rate', 10, 2)->default(0)->after('other_allowance');
            $table->boolean('pf_applicable')->default(true)->after('overtime_hourly_rate');
            $table->boolean('esic_applicable')->default(true)->after('pf_applicable');
            $table->boolean('pt_applicable')->default(true)->after('esic_applicable');
            $table->decimal('tds_monthly', 10, 2)->default(0)->after('pt_applicable');
            $table->string('bank_name', 120)->nullable()->after('tds_monthly');
            $table->string('account_number', 50)->nullable()->after('bank_name');
            $table->string('ifsc_code', 20)->nullable()->after('account_number');
            $table->string('pan_number', 20)->nullable()->after('ifsc_code');
            $table->string('uan_number', 30)->nullable()->after('pan_number');
            $table->string('esic_number', 30)->nullable()->after('uan_number');
        });

        // Auto-assign employee_code to existing users
        $users = DB::table('users')->orderBy('id')->get();
        foreach ($users as $u) {
            DB::table('users')->where('id', $u->id)->update([
                'employee_code' => 'EMP-' . str_pad($u->id, 4, '0', STR_PAD_LEFT),
            ]);
        }

        // 2. Replace employee_id with user_id in attendances, employee_advances, payslips
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('employee_advances');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('employees');

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('status', 20)->default('present'); // present, absent, half_day, leave, holiday
            $table->decimal('overtime_hours', 5, 2)->default(0);
            $table->string('remarks')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'attendance_date']);
            $table->index(['organization_id', 'attendance_date']);
        });

        Schema::create('employee_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('advance_date');
            $table->decimal('amount', 12, 2);
            $table->decimal('monthly_deduction', 12, 2)->default(0);
            $table->decimal('recovered_amount', 12, 2)->default(0);
            $table->string('status', 20)->default('active'); // active, settled, cancelled
            $table->string('payment_mode', 30)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('working_days', 5, 2)->default(26);
            $table->decimal('days_worked', 5, 2)->default(0);
            $table->decimal('overtime_hours', 6, 2)->default(0);
            $table->decimal('basic_earned', 12, 2)->default(0);
            $table->decimal('hra_earned', 12, 2)->default(0);
            $table->decimal('conveyance_earned', 12, 2)->default(0);
            $table->decimal('other_allowance_earned', 12, 2)->default(0);
            $table->decimal('overtime_pay', 12, 2)->default(0);
            $table->decimal('bonus', 12, 2)->default(0);
            $table->decimal('gross_salary', 12, 2)->default(0);
            $table->decimal('pf_employee', 12, 2)->default(0);
            $table->decimal('pf_employer', 12, 2)->default(0);
            $table->decimal('esic_employee', 12, 2)->default(0);
            $table->decimal('esic_employer', 12, 2)->default(0);
            $table->decimal('professional_tax', 12, 2)->default(0);
            $table->decimal('tds', 12, 2)->default(0);
            $table->decimal('advance_deduction', 12, 2)->default(0);
            $table->decimal('other_deduction', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            $table->decimal('net_salary', 12, 2)->default(0);
            $table->string('payment_mode', 30)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->boolean('is_paid')->default(false);
            $table->timestamp('paid_at')->nullable();
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique(['payroll_run_id', 'user_id']);
        });

        // 3. Remove separate 'employees.*' permissions (managed under users.*)
        $empPermIds = DB::table('permissions')->where('name', 'like', 'employees.%')->pluck('id');
        if ($empPermIds->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $empPermIds)->delete();
            DB::table('user_permission')->whereIn('permission_id', $empPermIds)->delete();
            DB::table('permissions')->whereIn('id', $empPermIds)->delete();
        }
    }

    public function down(): void
    {
        // Reversible if needed
    }
};
