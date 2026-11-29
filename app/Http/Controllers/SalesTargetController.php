<?php

namespace App\Http\Controllers;

use App\Models\SalesTarget;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SalesTargetController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }

        $targets = SalesTarget::buildProgressForPeriod($month);
        $salesUsers = User::where('role', 'sales')->orderBy('name')->get(['id', 'name', 'phone', 'is_active']);

        $totalTargetRevenue = array_sum(array_column($targets, 'target_revenue'));
        $totalActualRevenue = array_sum(array_column($targets, 'actual_revenue'));
        $totalTargetQty = array_sum(array_column($targets, 'target_qty'));
        $totalActualQty = array_sum(array_column($targets, 'actual_qty'));
        $achievedCount = count(array_filter($targets, fn ($t) => $t['is_achieved']));
        $withTargetCount = count(array_filter($targets, fn ($t) => $t['has_target']));

        return Inertia::render('SalesTargets/Index', [
            'month' => $month,
            'targets' => $targets,
            'salesUsers' => $salesUsers,
            'summary' => [
                'total_target_revenue' => $totalTargetRevenue,
                'total_actual_revenue' => $totalActualRevenue,
                'total_target_qty' => $totalTargetQty,
                'total_actual_qty' => $totalActualQty,
                'achieved_count' => $achievedCount,
                'with_target_count' => $withTargetCount,
                'total_sales_count' => count($targets),
                'team_revenue_percent' => $totalTargetRevenue > 0 ? round(($totalActualRevenue / $totalTargetRevenue) * 100, 1) : 0,
                'team_qty_percent' => $totalTargetQty > 0 ? round(($totalActualQty / $totalTargetQty) * 100, 1) : 0,
            ],
            'user' => Auth::user(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sales_id' => 'required|exists:users,id',
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'target_revenue' => 'required|numeric|min:0',
            'target_qty' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        SalesTarget::updateOrCreate(
            [
                'sales_id' => $validated['sales_id'],
                'period_month' => $validated['period_month'],
            ],
            [
                'target_revenue' => $validated['target_revenue'],
                'target_qty' => $validated['target_qty'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]
        );

        return redirect()->back()->with('success', 'Target sales berhasil disimpan.');
    }

    public function copyPrevious(Request $request)
    {
        $validated = $request->validate([
            'month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $targetMonth = $validated['month'];
        $prevMonth = Carbon::createFromFormat('Y-m', $targetMonth)->subMonth()->format('Y-m');

        $prevTargets = SalesTarget::where('period_month', $prevMonth)->get();
        if ($prevTargets->isEmpty()) {
            return redirect()->back()->with('error', "Tidak ada data target pada bulan sebelumnya ({$prevMonth}).");
        }

        $copied = 0;
        foreach ($prevTargets as $prev) {
            $exists = SalesTarget::where('sales_id', $prev->sales_id)
                ->where('period_month', $targetMonth)
                ->exists();

            if (!$exists) {
                SalesTarget::create([
                    'sales_id' => $prev->sales_id,
                    'period_month' => $targetMonth,
                    'target_revenue' => $prev->target_revenue,
                    'target_qty' => $prev->target_qty,
                    'notes' => $prev->notes,
                    'created_by' => Auth::id(),
                ]);
                $copied++;
            }
        }

        if ($copied === 0) {
            return redirect()->back()->with('success', 'Semua sales sudah memiliki target untuk bulan ini.');
        }

        return redirect()->back()->with('success', "Berhasil menyalin {$copied} target sales dari bulan {$prevMonth}.");
    }

    public function destroy(int $id)
    {
        $target = SalesTarget::findOrFail($id);
        $target->delete();

        return redirect()->back()->with('success', 'Target sales berhasil dihapus.');
    }
}

