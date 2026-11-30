<?php

namespace App\Http\Controllers;

use App\Services\Admin\Dashboard;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request, Dashboard $dashboard): View
    {
        return view('pages.admin.dashboard', $dashboard->overview($request->user('admin')));
    }
}
