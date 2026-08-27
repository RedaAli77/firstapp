<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المحادثات</title>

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

        .count {
            display: inline-block;
            background: #e0e7ff;
            color: #3730a3;
            padding: 6px 10px;
            border-radius: 8px;
        }

        .open-btn {
            display: inline-block;
            background: #2563eb;
            color: white;
            text-decoration: none;
            padding: 8px 14px;
            border-radius: 8px;
        }

        .empty {
            text-align: center;
            padding: 40px;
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

        <a href="{{ route('admin.courses.index') }}">
            📚 الكورسات
        </a>

        <a href="{{ route('admin.students.index') }}">
            👨‍🎓 الطلاب
        </a>

        <a href="{{ route('admin.teachers.index') }}">
            👨‍🏫 المعلمين
        </a>

        <a href="{{ route('admin.access-codes.index') }}">
            🔑 أكواد الكورسات
        </a>

        <a href="{{ route('admin.notifications.index') }}">
            🔔 الإشعارات
        </a>

        <a href="{{ route('admin.chats.index') }}" class="active">
            💬 المحادثات
        </a>

    </aside>

    <main class="main">

        <header class="header">
            <h3>إدارة المحادثات</h3>

            <span>
                {{ auth()->user()->name }}
            </span>
        </header>

        <section class="content">

            <h1>محادثات الكورسات</h1>

            <div class="table-card">

                @if ($courses->count() > 0)

                    <table>

                        <thead>
                        <tr>
                            <th>#</th>
                            <th>الكورس</th>
                            <th>المعلم</th>
                            <th>رقم المعلم</th>
                            <th>عدد الرسائل</th>
                            <th>فتح</th>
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
                                    {{ $course->teacher?->name ?? '-' }}
                                </td>

                                <td dir="ltr">
                                    {{ $course->teacher?->phone ?? '-' }}
                                </td>

                                <td>
                                    <span class="count">
                                        {{ $course->messages_count }}
                                    </span>
                                </td>

                                <td>
                                    <a
                                        href="{{ route('admin.chats.show', $course) }}"
                                        class="open-btn"
                                    >
                                        فتح المحادثة
                                    </a>
                                </td>

                            </tr>

                        @endforeach

                        </tbody>

                    </table>

                @else

                    <div class="empty">
                        لا توجد محادثات حالياً.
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