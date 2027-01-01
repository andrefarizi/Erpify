<?php

namespace App\Http\Controllers\Dashboard;

use App\Documents\Notifications;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __invoke(Request $request, Notifications $notifications): View
    {
        $user = $request->user();
        $rows = $notifications->latest($user);
        DB::table('users')->where('id', $user->id)->update(['data' => json_encode(['notifikasi_dibaca' => now()->toDateTimeString()] + ($user->data ?? []), JSON_UNESCAPED_UNICODE)]);

        return view('pages.dashboard.notifications', compact('rows'));
    }
}
