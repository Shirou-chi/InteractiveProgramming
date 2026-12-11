<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\DamageReport;
use App\Services\AvailabilityService;
use App\Services\ClosureConflictProcessor;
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

        $reports = DamageReport::with('unit.facility', 'reporter.user', 'assignee.user')
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->latest('id')
            ->paginate(6)
            ->withQueryString();

        $selected = DamageReport::with('unit.facility', 'reporter.user', 'assignee.user')->find($request->integer('report')) ?? $reports->first();
        $admins = Admin::with('user')->whereNull('revoked_at')->get();
        $maintenanceClosures = $selected?->closures()->orderBy('starts_at')->get() ?? collect();
        $maintenanceWindow = $maintenanceClosures->count() === 1 ? $maintenanceClosures->first() : null;

        $data = [
            'reports' => $reports,
            'selected' => $selected,
            'status' => $status,
            'counts' => DamageReport::pluck('status')->countBy(),
            'adminOptions' => $admins->pluck('user.name', 'user_id')->all(),
            'maintenanceWindow' => $maintenanceWindow,
            'olderMaintenanceWindows' => $maintenanceClosures->count() > 1,
        ];

        if ($request->ajax()) {
            return view('facility.admin.partials.damage-report-queue', $data);
        }

        return view('facility.admin.damage-reports', $data);
    }

    public function assign(Request $request, DamageReport $damageReport)
    {
        $data = $request->validate([
            'assigned_to' => ['required', 'integer', Rule::exists('admins', 'user_id')->whereNull('revoked_at')],
            ...$this->maintenanceRules(),
        ], [
            'assigned_to.required' => 'Pick an admin to assign.',
        ], [
            'assigned_to' => 'admin',
        ]);

        if ($damageReport->status !== DamageReport::OPEN) {
            return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
                ->with('error', $damageReport->code() . ' is no longer open for assignment.');
        }

        return $this->saveMaintenanceWindow($damageReport, $data, (int) $data['assigned_to'], true);
    }

    public function updateMaintenance(Request $request, DamageReport $damageReport)
    {
        $data = $request->validate($this->maintenanceRules());

        if ($damageReport->status !== DamageReport::ASSIGNED) {
            return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
                ->with('error', $damageReport->code() . ' must be assigned before its maintenance window can be changed.');
        }

        return $this->saveMaintenanceWindow($damageReport, $data, null, false);
    }

    public function conflicts(Request $request, DamageReport $damageReport)
    {
        if (! in_array($damageReport->status, [DamageReport::OPEN, DamageReport::ASSIGNED], true)) {
            return response()->json(['message' => 'This report has no active maintenance window.'], 409);
        }

        $data = $request->validate($this->maintenanceRules());
        $bookings = $this->maintenanceConflictBookings($damageReport)
            ->where('starts_at', '<', $data['maintenance_ends_at'])
            ->where('ends_at', '>', $data['maintenance_starts_at'])
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->get(['id', 'starts_at', 'ends_at', 'status', 'checked_in_at']);

        return response()->json([
            'bookings' => $bookings->map(fn ($booking) => [
                'code' => 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT),
                'startsAt' => $booking->starts_at->format('d M Y, H:i'),
                'endsAt' => $booking->ends_at->format('H:i'),
                'status' => ucfirst($booking->status),
                'checkedIn' => $booking->status === 'checked_in' && $booking->checked_in_at !== null,
                'inProgress' => $booking->starts_at->lte(now()),
            ])->values(),
        ]);
    }

    private function maintenanceConflictBookings(DamageReport $damageReport)
    {
        return $damageReport->unit->bookings()->where(function ($query) {
            $query->where(function ($activeBooking) {
                AvailabilityService::closureConflictBookings($activeBooking);
            })->orWhere(function ($checkedInBooking) {
                $checkedInBooking->where('status', 'checked_in')
                    ->whereNotNull('checked_in_at');
            });
        });
    }

    private function maintenanceRules(): array
    {
        return [
            'maintenance_starts_at' => ['required', 'date', 'after_or_equal:now'],
            'maintenance_ends_at' => ['required', 'date', 'after:maintenance_starts_at'],
        ];
    }

    private function saveMaintenanceWindow(DamageReport $damageReport, array $data, ?int $assignedTo, bool $assign): \Illuminate\Http\RedirectResponse
    {
        $result = DB::transaction(function () use ($damageReport, $data, $assignedTo, $assign) {
            $report = DamageReport::with('unit.facility')
                ->lockForUpdate()
                ->findOrFail($damageReport->id);

            $expectedStatus = $assign ? DamageReport::OPEN : DamageReport::ASSIGNED;
            if ($report->status !== $expectedStatus) {
                return ['error' => $report->code() . ' status changed. Refresh the page and try again.'];
            }

            $checkedInConflict = $report->unit->bookings()
                ->where('status', 'checked_in')
                ->whereNotNull('checked_in_at')
                ->where('starts_at', '<', $data['maintenance_ends_at'])
                ->where('ends_at', '>', $data['maintenance_starts_at'])
                ->exists();

            if ($checkedInConflict) {
                return ['error' => 'A booking has already checked in during that maintenance window. Choose a time range that does not overlap it.'];
            }

            $inProgressConflict = AvailabilityService::closureConflictBookings($report->unit->bookings())
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>', now())
                ->where('starts_at', '<', $data['maintenance_ends_at'])
                ->where('ends_at', '>', $data['maintenance_starts_at'])
                ->exists();

            if ($inProgressConflict) {
                return ['error' => 'A booking is already in progress during that range. Choose a maintenance start after it ends.'];
            }

            if ($assign) {
                $report->update([
                    'assigned_to' => $assignedTo,
                    'status' => DamageReport::ASSIGNED,
                ]);
            }

            $report->closures()->delete();
            $reason = mb_substr('Maintenance for damage report ' . $report->code() . ': ' . $report->description, 0, 255);
            $closure = $report->closures()->create([
                'facility_id' => $report->unit->facility_id,
                'unit_id' => $report->unit_id,
                'reason' => $reason,
                'starts_at' => $data['maintenance_starts_at'],
                'ends_at' => $data['maintenance_ends_at'],
            ]);

            return ['error' => null, 'closure_id' => $closure->id];
        });

        if ($result['error']) {
            return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
                ->with('error', $result['error']);
        }

        $effects = app(ClosureConflictProcessor::class)->processRepairClosureImmediately($result['closure_id']);
        $message = $assign
            ? $damageReport->code() . ' assigned. The unit is unavailable during the maintenance window.'
            : $damageReport->code() . ' maintenance window updated.';
        if ($effects['cancelled'] > 0) {
            $message .= ' Overlapping bookings were cancelled, refunds were started or queued for review, and affected users were notified.';
        }

        return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
            ->with('status', $message);
    }

    public function resolve(DamageReport $damageReport)
    {
        DB::transaction(function () use ($damageReport) {
            $report = DamageReport::lockForUpdate()->findOrFail($damageReport->id);
            $report->update(['status' => DamageReport::RESOLVED]);
            $report->closures()->delete();
        });

        return redirect()->route('facility.admin.damage-reports', ['report' => $damageReport->id])
            ->with('status', $damageReport->code() . ' resolved. Its maintenance closure was removed.');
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
