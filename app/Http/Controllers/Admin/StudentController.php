<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $page = $request->integer('page', 1);

        $cacheKey = 'admin_students_' . md5($search) . '_page_' . $page;

        $students = Cache::remember(
            $cacheKey,
            now()->addMinutes(10),
            function () use ($search) {

                return User::role('student')
                    ->when($search !== '', function ($query) use ($search) {

                        $query->where(function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });

                    })
                    ->latest()
                    ->paginate(10)
                    ->withQueryString();
            }
        );

        return view('admin.students.index', compact(
            'students',
            'search'
        ));
    }
}