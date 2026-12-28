<?php

namespace App\Http\Controllers\Dashboard;

use App\Documents\Inbox;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __invoke(Request $request, Inbox $inbox): View
    {
        return view('pages.dashboard.approvals', ['waiting' => $inbox->waiting($request->user()->id)]);
    }
}
