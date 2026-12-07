<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentApiController extends Controller
{
    public function status(Request $request)
    {
        $requestID = $request->query('requestID');

        if (! $request->filled(['requestID', 'timeStamp', 'bookingID']) || filter_var($request->query('bookingID'), FILTER_VALIDATE_INT) === false) {
            return $this->response(400, 'Invalid Request', null, $requestID);
        }

        $payment = Payment::where('booking_id', $request->query('bookingID'))->latest('id')->first();

        if (! $payment) {
            return $this->response(200, 'Payment Not Found', null, $requestID);
        }

        $data = [
            'bookingID' => $payment->booking_id,
            'paymentStatus' => $payment->status,
            'amount' => number_format($payment->amount, 2, '.', ''),
            'receiptNo' => $payment->receipt_no,
            'paidAt' => $payment->paid_at?->format('Y-m-d H:i:s'),
        ];

        return $this->response(200, 'Payment Found', $data, $requestID);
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
