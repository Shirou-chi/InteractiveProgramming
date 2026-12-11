<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Price;
use App\Models\Refund;
use App\Services\RefundService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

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
            'refundedAmount' => number_format($payment->refunds()->where('status', 'approved')->sum('amount'), 2, '.', ''),
        ];

        $parts = Payment::where('booking_id', $payment->booking_id)->whereIn('type', ['deposit', 'balance'])->get();

        if ($parts->isNotEmpty()) {
            $paid = $parts->whereIn('status', ['paid', 'partially_refunded']);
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
            $data['refundedAmount'] = number_format(Refund::whereIn('payment_id', $parts->pluck('id'))->where('status', 'approved')->sum('amount'), 2, '.', '');
        }

        return $this->response(200, 'Payment Found', $data, $requestID);
    }

    public function refund(Request $request)
    {
        $requestID = $request->input('requestID');

        if (! $this->hasModuleKey($request)) {
            return $this->response(401, 'Unauthorized', null, $requestID);
        }

        $validator = Validator::make($request->all(), [
            'requestID' => ['required', 'string', 'max:100'],
            'timeStamp' => ['required'],
            'paymentID' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(\.\d{1,2})?$/'],
            'reason' => ['required', 'string', 'min:1', 'max:255'],
        ]);

        if ($validator->fails()) {
            return $this->response(400, 'Invalid Request', null, $requestID);
        }

        $stored = Refund::with('payment')->where('request_id', $requestID)->first();

        if ($stored) {
            return $this->response(200, 'Refund Processed', $this->refundData($stored), $requestID);
        }

        $payment = Payment::find($request->input('paymentID'));

        if (! $payment) {
            return $this->response(404, 'Payment Not Found', null, $requestID);
        }

        try {
            $result = RefundService::refundAmount($payment, (float) $request->input('amount'), $request->input('reason'), $requestID);
        } catch (UniqueConstraintViolationException $e) {
            $stored = Refund::with('payment')->where('request_id', $requestID)->first();

            if (! $stored) {
                throw $e;
            }

            return $this->response(200, 'Refund Processed', $this->refundData($stored), $requestID);
        }

        if ($result['ok']) {
            return $this->response(200, 'Refund Processed', $this->refundData($result['refund']), $requestID);
        }

        $statuses = ['not_refundable' => 422, 'too_much' => 409, 'invalid_amount' => 400, 'stripe' => 502];

        return $this->response($statuses[$result['code']] ?? 502, $result['message'], null, $requestID);
    }

    private function refundData(Refund $refund)
    {
        $payment = $refund->payment;
        $refundedSoFar = Refund::where('payment_id', $payment->id)->where('status', 'approved')->where('id', '<=', $refund->id)->sum('amount');
        $left = round((float) $payment->amount - (float) $refundedSoFar, 2);

        return [
            'paymentID' => $payment->id,
            'refundID' => $refund->id,
            'refundedAmount' => number_format($refund->amount, 2, '.', ''),
            'remainingAmount' => number_format($left, 2, '.', ''),
            'paymentStatus' => $left > 0 ? 'partially_refunded' : 'refunded',
        ];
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
