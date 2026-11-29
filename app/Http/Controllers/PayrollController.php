<?php

namespace App\Http\Controllers;

use App\Models\Cashbox;
use App\Models\CashTransaction;
use App\Models\EmployeeSalaryConfig;
use App\Models\Payroll;
use App\Models\SalesTarget;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }

        $employees = User::with('salaryConfig')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'role', 'is_active']);

        $payrolls = Payroll::with(['user:id,name,role,phone', 'cashbox:id,name'])
            ->where('period_month', $month)
            ->orderBy('id', 'desc')
            ->get();

        $salesProgress = collect(SalesTarget::buildProgressForPeriod($month))->keyBy('sales_id');
        $cashboxes = Cashbox::orderBy('is_default', 'desc')->orderBy('name')->get(['id', 'name', 'balance', 'is_default']);

        return Inertia::render('Payrolls/Index', [
            'month' => $month,
            'employees' => $employees,
            'payrolls' => $payrolls,
            'salesProgress' => $salesProgress,
            'cashboxes' => $cashboxes,
            'settings' => Setting::getSettings(),
            'user' => Auth::user(),
        ]);
    }

    public function saveConfig(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'base_salary' => 'required|numeric|min:0',
            'meal_allowance' => 'required|numeric|min:0',
            'transport_allowance' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        EmployeeSalaryConfig::updateOrCreate(
            ['user_id' => $validated['user_id']],
            [
                'base_salary' => $validated['base_salary'],
                'meal_allowance' => $validated['meal_allowance'],
                'transport_allowance' => $validated['transport_allowance'],
                'notes' => $validated['notes'] ?? null,
                'updated_by' => Auth::id(),
            ]
        );

        return back()->with('success', 'Pengaturan gaji pokok & tunjangan karyawan berhasil disimpan.');
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'user_id' => 'nullable|exists:users,id',
        ]);

        $month = $validated['month'];
        $onlyUserId = $validated['user_id'] ?? null;

        $employees = User::with('salaryConfig')
            ->where('is_active', true)
            ->when($onlyUserId, fn ($q) => $q->where('id', $onlyUserId))
            ->get();

        $salesProgress = collect(SalesTarget::buildProgressForPeriod($month))->keyBy('sales_id');
        $generated = 0;

        DB::transaction(function () use ($employees, $salesProgress, $month, &$generated) {
            foreach ($employees as $emp) {
                $existing = Payroll::where('user_id', $emp->id)
                    ->where('period_month', $month)
                    ->first();

                if ($existing && $existing->status === 'paid') {
                    continue;
                }

                $cfg = $emp->salaryConfig;
                $baseSalary = (float) ($cfg?->base_salary ?? 0);
                $mealAllowance = (float) ($cfg?->meal_allowance ?? 0);
                $transportAllowance = (float) ($cfg?->transport_allowance ?? 0);

                $progress = $salesProgress->get($emp->id);
                $salesIncentive = (float) ($progress['total_estimated_incentive'] ?? 0);
                $incentiveDetails = $progress['item_targets'] ?? [];

                $otherBonus = (float) ($existing?->other_bonus ?? 0);
                $deductions = (float) ($existing?->deductions ?? 0);
                $totalSalary = max(0, $baseSalary + $mealAllowance + $transportAllowance + $salesIncentive + $otherBonus - $deductions);

                if ($existing) {
                    $existing->update([
                        'base_salary' => $baseSalary,
                        'meal_allowance' => $mealAllowance,
                        'transport_allowance' => $transportAllowance,
                        'sales_incentive' => $salesIncentive,
                        'total_salary' => $totalSalary,
                        'incentive_details' => $incentiveDetails,
                    ]);
                } else {
                    $payrollNumber = 'PAY-' . str_replace('-', '', $month) . '-' . strtoupper(substr(uniqid(), -4));
                    Payroll::create([
                        'payroll_number' => $payrollNumber,
                        'user_id' => $emp->id,
                        'period_month' => $month,
                        'base_salary' => $baseSalary,
                        'meal_allowance' => $mealAllowance,
                        'transport_allowance' => $transportAllowance,
                        'sales_incentive' => $salesIncentive,
                        'other_bonus' => 0,
                        'deductions' => 0,
                        'total_salary' => $totalSalary,
                        'incentive_details' => $incentiveDetails,
                        'status' => 'draft',
                        'created_by' => Auth::id(),
                    ]);
                }
                $generated++;
            }
        });

        return back()->with('success', "Berhasil menghitung & memperbarui {$generated} draft slip gaji untuk periode {$month}.");
    }

    public function update(Request $request, int $id)
    {
        $payroll = Payroll::findOrFail($id);
        if ($payroll->status === 'paid') {
            return back()->with('error', 'Slip gaji yang sudah dibayar (Lunas) tidak dapat diubah.');
        }

        $validated = $request->validate([
            'base_salary' => 'required|numeric|min:0',
            'meal_allowance' => 'required|numeric|min:0',
            'transport_allowance' => 'required|numeric|min:0',
            'sales_incentive' => 'required|numeric|min:0',
            'other_bonus' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $otherBonus = (float) ($validated['other_bonus'] ?? 0);
        $deductions = (float) ($validated['deductions'] ?? 0);
        $totalSalary = max(
            0,
            (float) $validated['base_salary']
            + (float) $validated['meal_allowance']
            + (float) $validated['transport_allowance']
            + (float) $validated['sales_incentive']
            + $otherBonus
            - $deductions
        );

        $payroll->update([
            'base_salary' => $validated['base_salary'],
            'meal_allowance' => $validated['meal_allowance'],
            'transport_allowance' => $validated['transport_allowance'],
            'sales_incentive' => $validated['sales_incentive'],
            'other_bonus' => $otherBonus,
            'deductions' => $deductions,
            'total_salary' => $totalSalary,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', "Slip gaji {$payroll->payroll_number} berhasil diperbarui.");
    }

    public function pay(Request $request, int $id)
    {
        $validated = $request->validate([
            'cashbox_id' => 'nullable|exists:cashboxes,id',
            'record_cash_out' => 'nullable|boolean',
        ]);

        return DB::transaction(function () use ($id, $validated, $request) {
            $payroll = Payroll::with('user')->findOrFail($id);
            if ($payroll->status === 'paid') {
                return back()->with('error', 'Slip gaji ini sudah dibayarkan sebelumnya.');
            }

            $cashboxId = $validated['cashbox_id'] ?? null;
            if ($request->boolean('record_cash_out', true) && $cashboxId && $payroll->total_salary > 0) {
                $cashbox = Cashbox::findOrFail($cashboxId);
                $cashbox->decrement('balance', (float) $payroll->total_salary);
                CashTransaction::create([
                    'cashbox_id' => $cashbox->id,
                    'user_id' => Auth::id(),
                    'type' => 'out',
                    'category' => 'Penggajian Karyawan',
                    'amount' => $payroll->total_salary,
                    'transaction_date' => now()->toDateString(),
                    'reference_type' => 'payroll',
                    'reference_id' => $payroll->id,
                    'description' => "Pembayaran Gaji {$payroll->user?->name} ({$payroll->period_month}) - {$payroll->payroll_number}",
                ]);
            }

            $payroll->update([
                'status' => 'paid',
                'paid_at' => now(),
                'cashbox_id' => $cashboxId,
            ]);

            return back()->with('success', "Gaji {$payroll->user?->name} ({$payroll->payroll_number}) berhasil dibayarkan!");
        });
    }

    public function destroy(int $id)
    {
        $payroll = Payroll::findOrFail($id);
        if ($payroll->status === 'paid') {
            return back()->with('error', 'Slip gaji yang sudah dibayar tidak dapat dihapus.');
        }
        $payroll->delete();

        return back()->with('success', 'Draft slip gaji berhasil dihapus.');
    }
}

