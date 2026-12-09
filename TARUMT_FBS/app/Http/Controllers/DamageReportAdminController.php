<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\DamageReport;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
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

        $reports = DamageReport::with('unit.facility', 'reporter.user', 'assignee.user')
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $selected = DamageReport::with('unit.facility', 'reporter.user', 'assignee.user')->find($request->integer('report')) ?? $reports->first();
        $admins = Admin::with('user')->whereNull('revoked_at')->get();
        $affectedBookings = $selected
            ? AvailabilityService::onlyTaken($selected->unit->bookings())
                ->where('starts_at', '>', now())
                ->orderBy('starts_at')
                ->get()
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

        if (in_array($damageReport->status, [DamageReport::RESOLVED, DamageReport::DISMISSED], true)) {
            return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
                ->with('error', $damageReport->code() . ' is already resolved, so it cannot be assigned.');
        }

        $damageReport->update([
            'assigned_to' => $data['assigned_to'],
            'status' => DamageReport::ASSIGNED,
        ]);

        return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
            ->with('status', $damageReport->code() . ' assigned.');
    }

    public function resolve(DamageReport $damageReport)
    {
        $damageReport->update(['status' => DamageReport::RESOLVED]);

        return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
            ->with('status', $damageReport->code() . ' resolved. The unit can be booked again.');
    }

    public function dismiss(DamageReport $damageReport)
    {
        if ($damageReport->status !== DamageReport::OPEN) {
            return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
                ->with('error', $damageReport->code() . ' can only be dismissed while it is open.');
        }

        $damageReport->update(['status' => DamageReport::DISMISSED]);

        return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
            ->with('status', $damageReport->code() . ' dismissed. The unit can be booked again.');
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
