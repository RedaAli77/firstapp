<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CourseController extends Controller
{
    /**
     * عرض قائمة الكورسات.
     */
    public function index(Request $request)
    {
        $page = max(
            1,
            $request->integer('page', 1)
        );

        /*
        |--------------------------------------------------------------------------
        | Cache Version
        |--------------------------------------------------------------------------
        |
        | عند إنشاء / تعديل / حذف كورس،
        | نرفع رقم النسخة بدل حذف Cache المشروع كله.
        |
        */

        $cacheVersion = Cache::get(
            'admin_courses_version',
            1
        );

        $cacheKey =
            "admin_courses_v{$cacheVersion}_page_{$page}";

        /*
        |--------------------------------------------------------------------------
        | Courses
        |--------------------------------------------------------------------------
        */

        $courses = Cache::remember(
            $cacheKey,
            now()->addMinutes(10),
            function () {
                return Course::query()
                    ->with([
                        'category:id,name',
                        'teacher:id,name,phone',
                    ])
                    ->latest()
                    ->paginate(10);
            }
        );

        return view(
            'admin.courses.index',
            compact('courses')
        );
    }

    /**
     * صفحة إنشاء كورس.
     */
    public function create()
    {
        /*
        |--------------------------------------------------------------------------
        | Active Categories
        |--------------------------------------------------------------------------
        */

        $categories = Category::query()
            ->where(
                'is_active',
                true
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Teachers
        |--------------------------------------------------------------------------
        |
        | نعتمد على Spatie Role.
        |
        */

        $teachers = User::role('teacher')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'phone',
            ]);

        return view(
            'admin.courses.create',
            compact(
                'categories',
                'teachers'
            )
        );
    }

    /**
     * إنشاء كورس.
     */
    public function store(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'category_id' => [
                'required',
                'integer',
                'exists:categories,id',
            ],

            'teacher_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],

            'title' => [
                'required',
                'string',
                'max:200',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'price' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],

            'status' => [
                'required',
                'in:draft,published,inactive',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Validate Category
        |--------------------------------------------------------------------------
        |
        | عند إنشاء كورس جديد نسمح فقط بقسم فعال.
        |
        */

        $category = Category::query()
            ->findOrFail(
                $validated['category_id']
            );

        if (!$category->is_active) {
            return back()
                ->withErrors([
                    'category_id' =>
                        'لا يمكن إضافة كورس إلى قسم غير فعال.',
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Teacher Role
        |--------------------------------------------------------------------------
        */

        $teacher = User::query()
            ->findOrFail(
                $validated['teacher_id']
            );

        if (!$teacher->hasRole('teacher')) {
            return back()
                ->withErrors([
                    'teacher_id' =>
                        'المستخدم المحدد ليس معلماً.',
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | Create Course
        |--------------------------------------------------------------------------
        */

        Course::query()
            ->create([
                'category_id' =>
                    $validated['category_id'],

                'teacher_id' =>
                    $validated['teacher_id'],

                'title' =>
                    $validated['title'],

                'description' =>
                    $validated['description']
                    ?? null,

                'price' =>
                    $validated['price'],

                'status' =>
                    $validated['status'],
            ]);

        /*
        |--------------------------------------------------------------------------
        | Clear Course List Cache
        |--------------------------------------------------------------------------
        */

        $this->invalidateCourseCache();

        return redirect()
            ->route(
                'admin.courses.index'
            )
            ->with(
                'success',
                'تم إضافة الكورس بنجاح.'
            );
    }

    /**
     * صفحة تعديل كورس.
     */
    public function edit(Course $course)
    {
        /*
        |--------------------------------------------------------------------------
        | Categories
        |--------------------------------------------------------------------------
        |
        | نظهر جميع الأقسام هنا حتى لو أصبح القسم الحالي غير فعال،
        | حتى لا تتعطل صفحة تعديل كورس قديم مرتبط به.
        |
        */

        $categories = Category::query()
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'is_active',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Teachers
        |--------------------------------------------------------------------------
        */

        $teachers = User::role('teacher')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'phone',
            ]);

        return view(
            'admin.courses.edit',
            compact(
                'course',
                'categories',
                'teachers'
            )
        );
    }

    /**
     * تعديل كورس.
     */
    public function update(
        Request $request,
        Course $course
    ) {
        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'category_id' => [
                'required',
                'integer',
                'exists:categories,id',
            ],

            'teacher_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],

            'title' => [
                'required',
                'string',
                'max:200',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'price' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],

            'status' => [
                'required',
                'in:draft,published,inactive',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Validate Category
        |--------------------------------------------------------------------------
        */

        $category = Category::query()
            ->findOrFail(
                $validated['category_id']
            );

        /*
        |--------------------------------------------------------------------------
        | Inactive Category Protection
        |--------------------------------------------------------------------------
        |
        | إذا كان الأدمن يحاول نقل الكورس إلى قسم غير فعال،
        | نمنعه.
        |
        | لكن إذا كان الكورس أصلًا مرتبطًا بنفس القسم غير الفعال،
        | نسمح بتعديل بقية بيانات الكورس.
        |
        */

        if (
            !$category->is_active &&
            $course->category_id !== $category->id
        ) {
            return back()
                ->withErrors([
                    'category_id' =>
                        'لا يمكن نقل الكورس إلى قسم غير فعال.',
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Teacher Role
        |--------------------------------------------------------------------------
        */

        $teacher = User::query()
            ->findOrFail(
                $validated['teacher_id']
            );

        if (!$teacher->hasRole('teacher')) {
            return back()
                ->withErrors([
                    'teacher_id' =>
                        'المستخدم المحدد ليس معلماً.',
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | Update Course
        |--------------------------------------------------------------------------
        */

        $course->update([
            'category_id' =>
                $validated['category_id'],

            'teacher_id' =>
                $validated['teacher_id'],

            'title' =>
                $validated['title'],

            'description' =>
                $validated['description']
                ?? null,

            'price' =>
                $validated['price'],

            'status' =>
                $validated['status'],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Cache
        |--------------------------------------------------------------------------
        */

        $this->invalidateCourseCache();

        return redirect()
            ->route(
                'admin.courses.index'
            )
            ->with(
                'success',
                'تم تعديل الكورس بنجاح.'
            );
    }

    /**
     * حذف كورس.
     */
    public function destroy(Course $course)
    {
        /*
        |--------------------------------------------------------------------------
        | Delete
        |--------------------------------------------------------------------------
        |
        | علاقات sections / lessons / enrollments وغيرها
        | يجب أن تعتمد على Foreign Keys / Cascade المناسبة
        | في قاعدة البيانات.
        |
        */

        $course->delete();

        /*
        |--------------------------------------------------------------------------
        | Cache
        |--------------------------------------------------------------------------
        */

        $this->invalidateCourseCache();

        return redirect()
            ->route(
                'admin.courses.index'
            )
            ->with(
                'success',
                'تم حذف الكورس بنجاح.'
            );
    }

    /**
     * تغيير نسخة Cache الخاصة بقائمة الكورسات.
     */
    private function invalidateCourseCache(): void
    {
        $versionKey =
            'admin_courses_version';

        if (!Cache::has($versionKey)) {
            Cache::forever(
                $versionKey,
                2
            );

            return;
        }

        Cache::increment(
            $versionKey
        );
    }
}