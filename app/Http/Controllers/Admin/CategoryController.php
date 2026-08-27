<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    /**
     * عرض الأقسام.
     */
    public function index(Request $request)
    {
        $page = max(
            1,
            $request->integer('page', 1)
        );

        $categories = Cache::remember(
            "admin_categories_page_{$page}",
            now()->addMinutes(10),
            function () {
                return Category::latest()
                    ->paginate(10);
            }
        );

        return view(
            'admin.categories.index',
            compact('categories')
        );
    }

    /**
     * صفحة إنشاء قسم.
     */
    public function create()
    {
        return view(
            'admin.categories.create'
        );
    }

    /**
     * إنشاء قسم جديد.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'is_active' => [
                'nullable',
                'boolean',
            ],

            'image' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Secure Image Upload
        |--------------------------------------------------------------------------
        */

        $imagePath = null;

        if ($request->hasFile('image')) {

            $image = $request->file('image');

            if (!$image->isValid()) {
                return back()
                    ->withErrors([
                        'image' =>
                            'فشل رفع الصورة.',
                    ])
                    ->withInput();
            }

            /*
            | لا نستخدم الاسم الأصلي.
            */

            $extension = strtolower(
                $image->extension()
            );

            $fileName =
                Str::uuid()->toString()
                . '.'
                . $extension;

            $imagePath = $image->storeAs(
                'categories',
                $fileName,
                'public'
            );

            if (!$imagePath) {
                return back()
                    ->withErrors([
                        'image' =>
                            'حدث خطأ أثناء حفظ الصورة.',
                    ])
                    ->withInput();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Create Category
        |--------------------------------------------------------------------------
        */

        try {
            Category::create([
                'name' =>
                    $validated['name'],

                'slug' =>
                    Str::slug($validated['name'])
                    . '-'
                    . Str::lower(Str::random(6)),

                'description' =>
                    $validated['description']
                    ?? null,

                'image' =>
                    $imagePath,

                'is_active' =>
                    $request->boolean(
                        'is_active'
                    ),
            ]);
        } catch (\Throwable $exception) {

            /*
            | إذا فشل إنشاء القسم نحذف الصورة
            | حتى لا يبقى ملف يتيم.
            */

            if (
                $imagePath &&
                Storage::disk('public')
                    ->exists($imagePath)
            ) {
                Storage::disk('public')
                    ->delete($imagePath);
            }

            throw $exception;
        }

        $this->clearCategoryCache();

        return redirect()
            ->route(
                'admin.categories.index'
            )
            ->with(
                'success',
                'تم إضافة القسم بنجاح.'
            );
    }

    /**
     * صفحة تعديل القسم.
     */
    public function edit(Category $category)
    {
        return view(
            'admin.categories.edit',
            compact('category')
        );
    }

    /**
     * تعديل القسم.
     */
    public function update(
        Request $request,
        Category $category
    ) {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'is_active' => [
                'nullable',
                'boolean',
            ],

            'image' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $oldImagePath =
            $category->image;

        $newImagePath = null;

        /*
        |--------------------------------------------------------------------------
        | New Image
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('image')) {

            $image = $request->file('image');

            if (!$image->isValid()) {
                return back()
                    ->withErrors([
                        'image' =>
                            'فشل رفع الصورة.',
                    ])
                    ->withInput();
            }

            $extension = strtolower(
                $image->extension()
            );

            $fileName =
                Str::uuid()->toString()
                . '.'
                . $extension;

            $newImagePath = $image->storeAs(
                'categories',
                $fileName,
                'public'
            );

            if (!$newImagePath) {
                return back()
                    ->withErrors([
                        'image' =>
                            'حدث خطأ أثناء حفظ الصورة.',
                    ])
                    ->withInput();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Update Category
        |--------------------------------------------------------------------------
        */

        try {
            $category->update([
                'name' =>
                    $validated['name'],

                'slug' =>
                    Str::slug($validated['name'])
                    . '-'
                    . Str::lower(Str::random(6)),

                'description' =>
                    $validated['description']
                    ?? null,

                'image' =>
                    $newImagePath
                    ?? $oldImagePath,

                'is_active' =>
                    $request->boolean(
                        'is_active'
                    ),
            ]);
        } catch (\Throwable $exception) {

            /*
            | إذا فشل تحديث قاعدة البيانات
            | نحذف الصورة الجديدة.
            */

            if (
                $newImagePath &&
                Storage::disk('public')
                    ->exists($newImagePath)
            ) {
                Storage::disk('public')
                    ->delete($newImagePath);
            }

            throw $exception;
        }

        /*
        |--------------------------------------------------------------------------
        | Delete Old Image
        |--------------------------------------------------------------------------
        |
        | نحذف القديمة فقط بعد نجاح تحديث DB.
        |
        */

        if (
            $newImagePath &&
            $oldImagePath &&
            $oldImagePath !== $newImagePath &&
            Storage::disk('public')
                ->exists($oldImagePath)
        ) {
            Storage::disk('public')
                ->delete($oldImagePath);
        }

        $this->clearCategoryCache();

        return redirect()
            ->route(
                'admin.categories.index'
            )
            ->with(
                'success',
                'تم تعديل القسم بنجاح.'
            );
    }

    /**
     * حذف القسم.
     */
    public function destroy(Category $category)
    {
        $imagePath =
            $category->image;

        $category->delete();

        /*
        |--------------------------------------------------------------------------
        | Delete Category Image
        |--------------------------------------------------------------------------
        */

        if (
            $imagePath &&
            Storage::disk('public')
                ->exists($imagePath)
        ) {
            Storage::disk('public')
                ->delete($imagePath);
        }

        $this->clearCategoryCache();

        return redirect()
            ->route(
                'admin.categories.index'
            )
            ->with(
                'success',
                'تم حذف القسم بنجاح.'
            );
    }

    /**
     * مسح Cache قوائم الأقسام.
     */
    private function clearCategoryCache(): void
    {
        for (
            $page = 1;
            $page <= 100;
            $page++
        ) {
            Cache::forget(
                "admin_categories_page_{$page}"
            );
        }
    }
}