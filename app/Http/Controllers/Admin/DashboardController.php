<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardStats;

class DashboardController extends Controller
{
    public function index(DashboardStats $stats)
    {
        return view('admin.index', $stats->overview());
    }
}
