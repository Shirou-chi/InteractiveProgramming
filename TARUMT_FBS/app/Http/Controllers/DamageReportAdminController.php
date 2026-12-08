<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\DamageReport;
use App\Support\AdminFacilityAccess;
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

        $reports = AdminFacilityAccess::scopeThroughUnit(DamageReport::with('unit.facility', 'reporter.user', 'assignee.user'))
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->get();

        $selected = $reports->firstWhere('id', $request->integer('report')) ?? $reports->first();
        $admins = $selected
            ? Admin::with('user')->whereNull('revoked_at')
                ->where(fn ($query) => $query
                    ->where('role', Admin::ROLE_SUPER_ADMIN)
                    ->orWhereHas('facilities', fn ($facilities) => $facilities->whereKey($selected->unit->facility_id)))
                ->get()
            : collect();

        return view('facility.admin.damage-reports', [
            'reports' => $reports,
            'selected' => $selected,
            'status' => $status,
            'counts' => AdminFacilityAccess::scopeThroughUnit(DamageReport::query())->pluck('status')->countBy(),
            'adminOptions' => $admins->pluck('user.name', 'user_id')->all(),
        ]);
    }

    public function assign(Request $request, DamageReport $damageReport)
    {
        AdminFacilityAccess::authorize($damageReport->unit->facility_id);
        $data = $request->validate([
            'assigned_to' => ['required', 'integer', Rule::exists('admins', 'user_id')->whereNull('revoked_at')],
        ], [
            'assigned_to.required' => 'Pick an admin to assign.',
        ], [
            'assigned_to' => 'admin',
        ]);

        $assignee = Admin::whereKey($data['assigned_to'])->whereNull('revoked_at')->firstOrFail();
        abort_unless($assignee->isSuperAdmin() || $assignee->facilities()->whereKey($damageReport->unit->facility_id)->exists(), 403);

        if ($damageReport->status === DamageReport::RESOLVED) {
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
        AdminFacilityAccess::authorize($damageReport->unit->facility_id);
        $damageReport->update(['status' => DamageReport::RESOLVED]);

        return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
            ->with('status', $damageReport->code() . ' resolved. The unit can be booked again.');
    }

    public function photo(DamageReport $damageReport)
    {
        AdminFacilityAccess::authorize($damageReport->unit->facility_id);
        $path = $damageReport->photo;

        if ($path === null || ! str_starts_with($path, 'damage-photos/') || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
