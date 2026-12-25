<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;

class UserController extends Controller
{
    public function list_user()
    {
        $lists = User::orderBy('created_at', 'desc')->paginate(10);
        $totalOrders = Order::count();

        return view('admin.users', compact('lists', 'totalOrders'));
    }
}
