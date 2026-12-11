<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Price;
use Illuminate\Http\Request;

class PaymentApiController extends Controller
{
    public function status(Request $request)
    {
        $requestID = $request->query('requestID');
        $admin = Admin::current();
        $member = Member::current();

        if (! $admin && ! $member && ! $this->hasModuleKey($request)) {
            return $this->response(401, 'Unauthorized', null, $requestID);
        }

        if (! $request->filled(['requestID', 'timeStamp', 'bookingID']) || filter_var($request->query('bookingID'), FILTER_VALIDATE_INT) === false) {
            return $this->response(400, 'Invalid Request', null, $requestID);
        }

        if (! $admin && $member && ! Booking::where('id', $request->query('bookingID'))->where('member_id', $member->user_id)->exists()) {
            return $this->response(200, 'Payment Not Found', null, $requestID);
        }

        $payment = Payment::where('booking_id', $request->query('bookingID'))->where('type', '!=', 'equipment')->latest('id')->first();

        if (! $payment) {
            $booking = Booking::with('unit')->find($request->query('bookingID'));

            if ($booking && $booking->status !== 'cancelled' && ! $booking->purpose && $this->isFree($booking)) {
                $data = [
                    'bookingID' => $booking->id,
                    'paymentStatus' => 'free',
                    'amount' => '0.00',
                    'receiptNo' => null,
                    'paidAt' => null,
                ];

                return $this->response(200, 'Payment Found', $data, $requestID);
            }

            return $this->response(200, 'Payment Not Found', null, $requestID);
        }

        $data = [
            'bookingID' => $payment->booking_id,
            'paymentStatus' => $payment->isPartlyPaid() ? 'partially_paid' : $payment->status,
            'amount' => number_format($payment->amount, 2, '.', ''),
            'receiptNo' => $payment->receipt_no,
            'paidAt' => $payment->paid_at?->format('Y-m-d H:i:s'),
        ];

        $parts = Payment::where('booking_id', $payment->booking_id)->whereIn('type', ['deposit', 'balance'])->get();

        if ($parts->isNotEmpty()) {
            $paid = $parts->where('status', 'paid');
            $latest = $paid->sortBy('paid_at')->last();

            if ($paid->count() === $parts->count()) {
                $data['paymentStatus'] = 'paid';
            } elseif ($paid->count() > 0) {
                $data['paymentStatus'] = 'partially_paid';
            } else {
                $data['paymentStatus'] = 'pending';
            }

            $data['amount'] = number_format($parts->sum('amount'), 2, '.', '');
            $data['receiptNo'] = $latest?->receipt_no;
            $data['paidAt'] = $latest?->paid_at?->format('Y-m-d H:i:s');
        }

        return $this->response(200, 'Payment Found', $data, $requestID);
    }

    private function hasModuleKey(Request $request)
    {
        $key = (string) config('services.module_api.key');

        return $key !== '' && hash_equals($key, (string) $request->header('X-Module-Key'));
    }

    private function isFree(Booking $booking)
    {
        $dayType = $booking->starts_at->isWeekend() ? 'weekend' : 'weekday';

        $price = Price::where('facility_id', $booking->unit->facility_id)
            ->where('role', $booking->booking_as)
            ->where('day_type', $dayType)
            ->first();

        return $price && (float) $price->amount <= 0;
    }

    private function response($status, $statusMessage, $data, $requestID)
    {
        $response['status'] = $status;
        $response['status_message'] = $statusMessage;
        $response['requestID'] = $requestID;
        $response['timeStamp'] = now()->format('Y-m-d H:i:s');
        $response['data'] = $data;

        return response()->json($response, $status);
    }
}
