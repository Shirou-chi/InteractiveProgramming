<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Closure;
use App\Models\DamageReport;
use App\Models\Unit;
use App\Services\BookingRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DamageReportAdminController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        if (! in_array($status, DamageReport::STATUSES, true)) {
            $status = null;
        }

        $reports = DamageReport::with('unit.facility', 'reporter.user', 'assignee.user', 'closure')
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $selected = DamageReport::with('unit.facility', 'reporter.user', 'assignee.user')->find($request->integer('report')) ?? $reports->first();
        $admins = Admin::with('user')->whereNull('revoked_at')->get();
        $affectedBookings = $selected && $selected->status === DamageReport::OPEN
            ? $this->upcomingBookings($selected)->get()
            : collect();

        return view('facility.admin.damage-reports', [
            'reports' => $reports,
            'selected' => $selected,
            'status' => $status,
            'counts' => DamageReport::pluck('status')->countBy(),
            'adminOptions' => $admins->pluck('user.name', 'user_id')->all(),
            'affectedBookings' => $affectedBookings,
        ]);
    }

    public function assign(Request $request, DamageReport $damageReport)
    {
        $data = $request->validate([
            'assigned_to' => ['required', 'integer', Rule::exists('admins', 'user_id')->whereNull('revoked_at')],
        ], [
            'assigned_to.required' => 'Pick an admin to assign.',
        ], [
            'assigned_to' => 'admin',
        ]);

        if ($damageReport->status !== DamageReport::OPEN) {
            return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
                ->with('error', $damageReport->code() . ' has already been reviewed.');
        }

        $confirmed = DB::transaction(function () use ($damageReport, $data) {
            Unit::lockForUpdate()->findOrFail($damageReport->unit_id);
            $report = DamageReport::lockForUpdate()->findOrFail($damageReport->id);
            if ($report->status !== DamageReport::OPEN) {
                return false;
            }
            if ($this->upcomingBookings($report)->exists()) {
                return false;
            }

            $unit = $report->unit;
            $closure = Closure::create([
                'facility_id' => $unit->facility_id,
                'unit_id' => $unit->id,
                'reason' => 'Under repair',
                'starts_at' => now(),
                'ends_at' => now()->addYears(10),
            ]);
            $report->update(['assigned_to' => $data['assigned_to'], 'status' => DamageReport::ASSIGNED, 'closure_id' => $closure->id]);
            return true;
        });

        if (! $confirmed) {
            return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
                ->with('error', 'Move or cancel any upcoming bookings before confirming this report, then try again.');
        }

        return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
            ->with('status', $damageReport->code() . ' confirmed. The unit is closed until this report is resolved.');
    }

    public function resolve(DamageReport $damageReport)
    {
        if ($damageReport->status !== DamageReport::ASSIGNED) {
            return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
                ->with('error', 'Only confirmed repair reports can be resolved.');
        }

        DB::transaction(function () use ($damageReport) {
            $report = DamageReport::lockForUpdate()->findOrFail($damageReport->id);
            if ($report->status !== DamageReport::ASSIGNED) {
                return;
            }
            if ($report->closure && $report->closure->ends_at->isFuture()) {
                $report->closure->update(['ends_at' => now()]);
            }
            $report->update(['status' => DamageReport::RESOLVED]);
        });

        return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
            ->with('status', $damageReport->code() . ' resolved. Its repair closure has ended.');
    }

    public function dismiss(DamageReport $damageReport)
    {
        if ($damageReport->status !== DamageReport::OPEN) {
            return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
                ->with('error', 'Only pending reports can be dismissed.');
        }

        $damageReport->update(['status' => DamageReport::DISMISSED]);

        return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
            ->with('status', $damageReport->code() . ' dismissed.');
    }

    private function upcomingBookings(DamageReport $report)
    {
        return BookingRules::bookingsBlockingDeactivation()
            ->where('unit_id', $report->unit_id)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at');
    }

    public function photo(DamageReport $damageReport)
    {
        $path = $damageReport->photo;

        if ($path === null || ! str_starts_with($path, 'damage-photos/') || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
