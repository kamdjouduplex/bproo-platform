<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard): View
    {
        $period = Period::resolve($request->string('periode')->toString(), $request->string('date')->toString() ?: null);

        return view('dashboard.index', [
            'period' => $period,
            'summary' => $dashboard->summarize($period),
        ]);
    }
}
