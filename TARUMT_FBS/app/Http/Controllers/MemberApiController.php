<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\PenaltyService;
use Illuminate\Http\Request;

class MemberApiController extends Controller
{
    public function eligibility(Request $request)
    {
        $requestID = $request->query('requestID');

        if (! $request->filled(['requestID', 'timeStamp', 'userID']) || filter_var($request->query('userID'), FILTER_VALIDATE_INT) === false) {
            return $this->response(400, 'Invalid Request', null, $requestID);
        }

        $member = Member::with('user')->find($request->query('userID'));

        if (! $member) {
            return $this->response(200, 'Member Not Found', null, $requestID);
        }

        $ban = PenaltyService::activeBan($member);

        $data = [
            'userID' => $member->user_id,
            'role' => $member->accountType(),
            'accountStatus' => $member->user->status,
            'banned' => $ban !== null,
            'banUntil' => $ban?->ends_at?->format('Y-m-d H:i:s'),
        ];

        return $this->response(200, 'Member Found', $data, $requestID);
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
