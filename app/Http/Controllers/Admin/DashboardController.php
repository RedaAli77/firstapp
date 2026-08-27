<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $studentsCount = User::role('student')->count();

        $teachersCount = User::role('teacher')->count();

        $adminsCount = User::role('admin')->count();

        return view('admin.dashboard', [
            'studentsCount' => $studentsCount,
            'teachersCount' => $teachersCount,
            'adminsCount' => $adminsCount,
        ]);
    }
}