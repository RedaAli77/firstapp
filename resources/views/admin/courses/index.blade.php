<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الكورسات</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Tahoma, Arial, sans-serif;
            background: #f5f7fb;
            color: #1f2937;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 260px;
            background: #111827;
            color: white;
            padding: 25px 20px;
        }

        .sidebar h2 {
            text-align: center;
            margin-top: 0;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: #d1d5db;
            text-decoration: none;
            padding: 13px 15px;
            margin-bottom: 8px;
            border-radius: 10px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
            color: white;
        }

        .main {
            flex: 1;
        }

        .header {
            background: white;
            padding: 18px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e5e7eb;
        }

        .content {
            padding: 30px;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .add-btn {
            background: #2563eb;
            color: white;
            text-decoration: none;
            padding: 12px 18px;
            border-radius: 10px;
            font-weight: bold;
        }

        .table-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 15px;
            text-align: right;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            background: #f9fafb;
        }

        .status {
            padding: 6px 10px;
            border-radius: 8px;
            display: inline-block;
        }

        .published {
            background: #dcfce7;
            color: #166534;
        }

        .draft {
            background: #fef3c7;
            color: #92400e;
        }

        .inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .actions {
            display: flex;
            gap: 8px;
        }

        .edit-btn {
            background: #f59e0b;
            color: white;
            text-decoration: none;
            padding: 7px 12px;
            border-radius: 7px;
        }

        .delete-btn {
            background: #ef4444;
            color: white;
            border: none;
            padding: 7px 12px;
            border-radius: 7px;
            cursor: pointer;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #6b7280;
        }

        .pagination {
            margin-top: 20px;
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <h2>🎓 الإدارة</h2>

        <a href="{{ route('admin.dashboard') }}">
            🏠 الرئيسية
        </a>

        <a href="{{ route('admin.categories.index') }}">
            📂 الأقسام
        </a>

        <a href="{{ route('admin.courses.index') }}" class="active">
            📚 الكورسات
        </a>

        <a href="#">
            👨‍🎓 الطلاب
        </a>

        <a href="#">
            👨‍🏫 المعلمين
        </a>

        <a href="#">
            🔑 أكواد الكورسات
        </a>

        <a href="#">
            🔔 الإشعارات
        </a>

        <a href="#">
            💬 المحادثات
        </a>

    </aside>

    <main class="main">

        <header class="header">

            <h3>إدارة الكورسات</h3>

            <span>
                {{ auth()->user()->name }}
            </span>

        </header>

        <section class="content">

            @if (session('success'))
                <div class="success">
                    {{ session('success') }}
                </div>
            @endif

            <div class="top-bar">

                <h1>الكورسات</h1>

                <a
                    href="{{ route('admin.courses.create') }}"
                    class="add-btn"
                >
                    + إضافة كورس
                </a>

            </div>

            <div class="table-card">

                @if ($courses->count() > 0)

                    <table>

                        <thead>
                        <tr>
                            <th>#</th>
                            <th>اسم الكورس</th>
                            <th>القسم</th>
                            <th>المعلم</th>
                            <th>السعر</th>
                            <th>الحالة</th>
                            <th>العمليات</th>
                        </tr>
                        </thead>

                        <tbody>

                        @foreach ($courses as $course)

                            <tr>

                                <td>
                                    {{ $course->id }}
                                </td>

                                <td>
                                    {{ $course->title }}
                                </td>

                                <td>
                                    {{ $course->category?->name ?? '-' }}
                                </td>

                                <td>
                                    {{ $course->teacher?->name ?? '-' }}
                                </td>

                                <td>
                                    {{ number_format($course->price, 2) }}
                                </td>

                                <td>

                                    @if ($course->status === 'published')

                                        <span class="status published">
                                            منشور
                                        </span>

                                    @elseif ($course->status === 'draft')

                                        <span class="status draft">
                                            مسودة
                                        </span>

                                    @else

                                        <span class="status inactive">
                                            غير فعال
                                        </span>

                                    @endif

                                </td>

                                <td>

                                    <div class="actions">

                                        <a
                                            href="{{ route('admin.courses.edit', $course) }}"
                                            class="edit-btn"
                                        >
                                            تعديل
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.courses.destroy', $course) }}"
                                            onsubmit="return confirm('هل أنت متأكد من حذف الكورس؟');"
                                        >

                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="delete-btn"
                                            >
                                                حذف
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        @endforeach

                        </tbody>

                    </table>

                @else

                    <div class="empty">
                        لا توجد كورسات حالياً.
                    </div>

                @endif

            </div>

            <div class="pagination">
                {{ $courses->links() }}
            </div>

        </section>

    </main>

</div>

</body>
</html>