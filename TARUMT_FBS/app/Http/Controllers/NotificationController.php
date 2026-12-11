<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Observers\NotificationCenter;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function unreadCount()
    {
        return response()->json(['unread' => Auth::user()->notifications()->whereNull('read_at')->count()]);
    }

    public function index(Request $request)
    {
        $unreadOnly = $request->query('filter') === 'unread';

        $notifications = Notification::where('user_id', Auth::id())
            ->when($unreadOnly, fn ($query) => $query->whereNull('read_at'))
            ->latest()
            ->latest('id')
            ->simplePaginate(20)
            ->withQueryString();

        $groups = $notifications->getCollection()->groupBy(function ($notification) {
            return $notification->created_at->timezone('Asia/Kuala_Lumpur')->isSameDay(now('Asia/Kuala_Lumpur')) ? 'Today' : 'Earlier';
        });

        $totalCount = Notification::where('user_id', Auth::id())->count();
        $unreadCount = Notification::where('user_id', Auth::id())->whereNull('read_at')->count();

        $emailOn = NotificationPreference::where('user_id', Auth::id())->orderBy('id')->get()->unique('type')->pluck('send_email', 'type');
        if (! $emailOn->has('split_request')) {
            $emailOn->put('split_request', true);
        }
        $types = NotificationCenter::TYPES;
        $emailTypes = Arr::except($types, 'ban');

        return view('member.notifications', compact('notifications', 'groups', 'unreadOnly', 'totalCount', 'unreadCount', 'emailOn', 'types', 'emailTypes'));
    }

    public function markRead($id)
    {
        $notification = Notification::where('user_id', Auth::id())->findOrFail($id);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return redirect(url()->previous(route('member.notifications')) . '#n' . $notification->id);
    }

    public function open($id)
    {
        $notification = Notification::where('user_id', Auth::id())->findOrFail($id);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return redirect()->to($notification->link() ?? route('member.notifications'));
    }

    public function markAllRead()
    {
        Notification::where('user_id', Auth::id())->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }

    public function savePreferences(Request $request)
    {
        $request->validate([
            'email' => ['nullable', 'array:' . implode(',', array_keys(NotificationCenter::TYPES))],
            'email.*' => ['boolean'],
        ]);

        DB::transaction(function () use ($request) {
            User::whereKey(Auth::id())->lockForUpdate()->first();

            foreach (array_keys(Arr::except(NotificationCenter::TYPES, 'ban')) as $type) {
                NotificationPreference::updateOrCreate(
                    ['user_id' => Auth::id(), 'type' => $type],
                    ['send_email' => $request->boolean('email.' . $type)],
                );
            }
        });

        return back()->with('status', 'Email preferences saved.');
    }
}
