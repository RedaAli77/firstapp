<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>أكواد الكورسات</title>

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

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
        }

        .card h2 {
            margin-top: 0;
        }

        .form-row {
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        select,
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 9px;
            font-size: 15px;
            background: white;
        }

        .btn {
            display: inline-block;
            border: none;
            border-radius: 9px;
            padding: 12px 20px;
            cursor: pointer;
            text-decoration: none;
            font-size: 15px;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .errors {
            background: #fee2e2;
            color: #991b1b;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .errors ul {
            margin: 0;
            padding-right: 20px;
        }

        .filters {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .table-wrapper {
            overflow-x: auto;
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
            white-space: nowrap;
        }

        th {
            background: #f9fafb;
        }

        .code {
            font-family: Consolas, monospace;
            font-weight: bold;
            direction: ltr;
            display: inline-block;
            letter-spacing: 1px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 8px;
            font-size: 14px;
        }

        .unused {
            background: #dcfce7;
            color: #166534;
        }

        .used {
            background: #fee2e2;
            color: #991b1b;
        }

        .empty {
            padding: 35px;
            text-align: center;
            color: #6b7280;
        }

        .pagination {
            margin-top: 20px;
        }

        @media (max-width: 900px) {
            .sidebar {
                width: 210px;
            }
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

        <a href="{{ route('admin.courses.index') }}">
            📚 الكورسات
        </a>

        <a href="{{ route('admin.students.index') }}">
            👨‍🎓 الطلاب
        </a>

        <a href="{{ route('admin.teachers.index') }}">
            👨‍🏫 المعلمين
        </a>

        <a href="{{ route('admin.access-codes.index') }}" class="active">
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

            <h3>أكواد الكورسات</h3>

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

            @if ($errors->any())
                <div class="errors">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- اختيار الكورس --}}
            <div class="card">

                <h2>اختيار الكورس</h2>

                <form
                    method="GET"
                    action="{{ route('admin.access-codes.index') }}"
                >

                    <div class="form-row">

                        <div class="form-group">

                            <label for="course_id">
                                الكورس
                            </label>

                            <select
                                id="course_id"
                                name="course_id"
                                required
                            >

                                <option value="">
                                    اختر الكورس
                                </option>

                                @foreach ($courses as $course)

                                    <option
                                        value="{{ $course->id }}"
                                        {{ (string) $courseId === (string) $course->id ? 'selected' : '' }}
                                    >
                                        {{ $course->title }}
                                    </option>

                                @endforeach

                            </select>

                        </div>

                        <div>

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >
                                عرض الأكواد
                            </button>

                        </div>

                    </div>

                </form>

            </div>

            @if ($selectedCourse)

                {{-- إنشاء أكواد --}}
                <div class="card">

                    <h2>
                        إنشاء أكواد جديدة لـ:
                        {{ $selectedCourse->title }}
                    </h2>

                    <form
                        method="POST"
                        action="{{ route('admin.access-codes.store') }}"
                    >

                        @csrf

                        <input
                            type="hidden"
                            name="course_id"
                            value="{{ $selectedCourse->id }}"
                        >

                        <div class="form-row">

                            <div class="form-group">

                                <label for="count">
                                    عدد الأكواد
                                </label>

                                <input
                                    id="count"
                                    type="number"
                                    name="count"
                                    value="{{ old('count', 1) }}"
                                    min="1"
                                    max="100"
                                    required
                                >

                            </div>

                            <div>

                                <button
                                    type="submit"
                                    class="btn btn-primary"
                                >
                                    🔑 إنشاء الأكواد
                                </button>

                            </div>

                        </div>

                    </form>

                </div>

                {{-- عرض الأكواد --}}
                <div class="card">

                    <h2>
                        أكواد {{ $selectedCourse->title }}
                    </h2>

                    <div class="filters">

                        <a
                            href="{{ route('admin.access-codes.index', [
                                'course_id' => $selectedCourse->id
                            ]) }}"
                            class="btn btn-secondary"
                        >
                            الكل
                        </a>

                        <a
                            href="{{ route('admin.access-codes.index', [
                                'course_id' => $selectedCourse->id,
                                'status' => 'unused'
                            ]) }}"
                            class="btn btn-secondary"
                        >
                            غير المستخدمة
                        </a>

                        <a
                            href="{{ route('admin.access-codes.index', [
                                'course_id' => $selectedCourse->id,
                                'status' => 'used'
                            ]) }}"
                            class="btn btn-secondary"
                        >
                            المستخدمة
                        </a>

                    </div>

                    @if ($codes && $codes->count() > 0)

                        <div class="table-wrapper">

                            <table>

                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الكود</th>
                                    <th>الحالة</th>
                                    <th>استخدمه</th>
                                    <th>رقم الطالب</th>
                                    <th>وقت الاستخدام</th>
                                    <th>تاريخ الإنشاء</th>
                                </tr>
                                </thead>

                                <tbody>

                                @foreach ($codes as $accessCode)

                                    <tr>

                                        <td>
                                            {{ $accessCode->id }}
                                        </td>

                                        <td>
                                            <span class="code">
                                                {{ $accessCode->code }}
                                            </span>
                                        </td>

                                        <td>

                                            @if ($accessCode->is_used)

                                                <span class="status used">
                                                    مستخدم
                                                </span>

                                            @else

                                                <span class="status unused">
                                                    غير مستخدم
                                                </span>

                                            @endif

                                        </td>

                                        <td>
                                            {{ $accessCode->usedBy?->name ?? '-' }}
                                        </td>

                                        <td dir="ltr">
                                            {{ $accessCode->usedBy?->phone ?? '-' }}
                                        </td>

                                        <td>
                                            {{ $accessCode->used_at?->format('Y-m-d H:i') ?? '-' }}
                                        </td>

                                        <td>
                                            {{ $accessCode->created_at?->format('Y-m-d H:i') ?? '-' }}
                                        </td>

                                    </tr>

                                @endforeach

                                </tbody>

                            </table>

                        </div>

                        <div class="pagination">
                            {{ $codes->links() }}
                        </div>

                    @else

                        <div class="empty">
                            لا توجد أكواد لهذا الكورس حالياً.
                        </div>

                    @endif

                </div>

            @else

                <div class="card">
                    <div class="empty">
                        اختر كورساً لعرض وإنشاء أكواد الدخول الخاصة به.
                    </div>
                </div>

            @endif

        </section>

    </main>

</div>

</body>
</html>