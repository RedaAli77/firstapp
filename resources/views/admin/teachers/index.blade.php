<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>إدارة المعلمين</title>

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
            gap: 20px;
            margin-bottom: 25px;
        }

        .search-form {
            display: flex;
            gap: 10px;
        }

        .search-form input {
            width: 280px;
            padding: 11px 13px;
            border: 1px solid #d1d5db;
            border-radius: 9px;
            font-size: 15px;
        }

        .search-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 9px;
            cursor: pointer;
        }

        .reset-btn {
            background: #e5e7eb;
            color: #374151;
            text-decoration: none;
            padding: 11px 18px;
            border-radius: 9px;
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
            padding: 16px;
            text-align: right;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            background: #f9fafb;
        }

        .empty {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }

        .pagination {
            margin-top: 20px;
        }

        @media (max-width: 900px) {
            .top-bar {
                flex-direction: column;
                align-items: stretch;
            }

            .search-form {
                flex-wrap: wrap;
            }

            .search-form input {
                width: 100%;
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

        <a href="{{ route('admin.teachers.index') }}" class="active">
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

            <h3>إدارة المعلمين</h3>

            <span>
                {{ auth()->user()->name }}
            </span>

        </header>

        <section class="content">

            <div class="top-bar">

                <h1>المعلمين</h1>

                <form
                    method="GET"
                    action="{{ route('admin.teachers.index') }}"
                    class="search-form"
                >

                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="ابحث بالاسم أو رقم الهاتف"
                    >

                    <button
                        type="submit"
                        class="search-btn"
                    >
                        بحث
                    </button>

                    @if ($search !== '')

                        <a
                            href="{{ route('admin.teachers.index') }}"
                            class="reset-btn"
                        >
                            مسح البحث
                        </a>

                    @endif

                </form>

            </div>

            <div class="table-card">

                @if ($teachers->count() > 0)

                    <table>

                        <thead>
                        <tr>
                            <th>#</th>
                            <th>اسم المعلم</th>
                            <th>رقم الهاتف</th>
                            <th>تاريخ إنشاء الحساب</th>
                        </tr>
                        </thead>

                        <tbody>

                        @foreach ($teachers as $teacher)

                            <tr>

                                <td>
                                    {{ $teacher->id }}
                                </td>

                                <td>
                                    {{ $teacher->name }}
                                </td>

                                <td dir="ltr">
                                    {{ $teacher->phone }}
                                </td>

                                <td>
                                    {{ $teacher->created_at?->format('Y-m-d H:i') ?? '-' }}
                                </td>

                            </tr>

                        @endforeach

                        </tbody>

                    </table>

                @else

                    <div class="empty">
                        لا يوجد معلمين مطابقون للبحث.
                    </div>

                @endif

            </div>

            <div class="pagination">
                {{ $teachers->links() }}
            </div>

        </section>

    </main>

</div>

</body>
</html>