<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;

class MemberServiceStubController extends Controller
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

        if ($member->studentProfile()->exists()) {
            $role = 'student';
        } elseif ($member->staffProfile()->exists()) {
            $role = 'staff';
        } elseif ($member->alumniProfile()->exists()) {
            $role = 'alumni';
        } else {
            $role = 'public';
        }

        $bans = $member->penalties()->where('type', 'ban')->where('status', 'active')->where(function ($query) {
            $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
        });
        $banUntil = $bans->max('ends_at');

        $data = [
            'userID' => $member->user_id,
            'role' => $role,
            'accountStatus' => $member->user->status,
            'banned' => $bans->exists(),
            'banUntil' => $banUntil ? date('Y-m-d H:i:s', strtotime($banUntil)) : null,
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
