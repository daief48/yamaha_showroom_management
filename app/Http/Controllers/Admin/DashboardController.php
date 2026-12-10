<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard)
    {
        if (! $request->user()->hasPermission('dashboard.view')) {
            return view('admin.dashboard.welcome');
        }

        return view('admin.dashboard.index', ['d' => $dashboard->data()]);
    }
}
