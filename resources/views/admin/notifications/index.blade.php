<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>إدارة الإشعارات</title>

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

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 9px;
            font-size: 15px;
            font-family: inherit;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        .btn {
            border: none;
            padding: 12px 20px;
            border-radius: 9px;
            cursor: pointer;
            font-size: 15px;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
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

        .target-options {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .target-option {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 15px;
        }

        .target-option input {
            width: auto;
            margin-left: 7px;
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
            padding: 14px;
            text-align: right;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            background: #f9fafb;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 8px;
            background: #e0e7ff;
            color: #3730a3;
        }

        .pagination {
            margin-top: 20px;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #6b7280;
        }

        @media (max-width: 900px) {
            .target-options {
                grid-template-columns: 1fr;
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

        <a href="{{ route('admin.access-codes.index') }}">
            🔑 أكواد الكورسات
        </a>

        <a href="{{ route('admin.notifications.index') }}" class="active">
            🔔 الإشعارات
        </a>

        <a href="#">
            💬 المحادثات
        </a>

    </aside>

    <main class="main">

        <header class="header">

            <h3>إدارة الإشعارات</h3>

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

            <div class="card">

                <h2>🔔 إرسال إشعار جديد</h2>

                <form
                    method="POST"
                    action="{{ route('admin.notifications.send') }}"
                >

                    @csrf

                    <div class="form-group">

                        <label>
                            إرسال إلى
                        </label>

                        <div class="target-options">

                            <label class="target-option">
                                <input
                                    type="radio"
                                    name="target"
                                    value="all_students"
                                    {{ old('target', 'all_students') === 'all_students' ? 'checked' : '' }}
                                >

                                👨‍🎓 جميع الطلاب
                            </label>

                            <label class="target-option">
                                <input
                                    type="radio"
                                    name="target"
                                    value="all_teachers"
                                    {{ old('target') === 'all_teachers' ? 'checked' : '' }}
                                >

                                👨‍🏫 جميع المعلمين
                            </label>

                            <label class="target-option">
                                <input
                                    type="radio"
                                    name="target"
                                    value="user"
                                    {{ old('target') === 'user' ? 'checked' : '' }}
                                >

                                👤 مستخدم محدد
                            </label>

                        </div>

                    </div>

                    <div
                        class="form-group"
                        id="userSelection"
                        style="display:none;"
                    >

                        <label for="user_id">
                            المستخدم
                        </label>

                        <select
                            name="user_id"
                            id="user_id"
                        >

                            <option value="">
                                اختر المستخدم
                            </option>

                            @foreach ($users as $user)

                                <option
                                    value="{{ $user->id }}"
                                    {{ (string) old('user_id') === (string) $user->id ? 'selected' : '' }}
                                >
                                    {{ $user->name }}
                                    -
                                    {{ $user->phone }}
                                </option>

                            @endforeach

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="title">
                            عنوان الإشعار
                        </label>

                        <input
                            id="title"
                            type="text"
                            name="title"
                            maxlength="255"
                            value="{{ old('title') }}"
                            placeholder="مثال: كورس جديد متاح"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="body">
                            نص الإشعار
                        </label>

                        <textarea
                            id="body"
                            name="body"
                            maxlength="2000"
                            placeholder="اكتب نص الإشعار هنا..."
                            required
                        >{{ old('body') }}</textarea>

                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        🔔 إرسال الإشعار
                    </button>

                </form>

            </div>

            <div class="card">

                <h2>سجل الإشعارات</h2>

                @if ($notifications->count() > 0)

                    <div class="table-wrapper">

                        <table>

                            <thead>
                            <tr>
                                <th>#</th>
                                <th>العنوان</th>
                                <th>الجهة</th>
                                <th>المستخدم</th>
                                <th>الأجهزة</th>
                                <th>نجح</th>
                                <th>فشل</th>
                                <th>وقت الإرسال</th>
                            </tr>
                            </thead>

                            <tbody>

                            @foreach ($notifications as $notification)

                                <tr>

                                    <td>
                                        {{ $notification->id }}
                                    </td>

                                    <td>
                                        {{ $notification->title }}
                                    </td>

                                    <td>
                                        <span class="badge">
                                            @if ($notification->target_type === 'all_students')
                                                جميع الطلاب
                                            @elseif ($notification->target_type === 'all_teachers')
                                                جميع المعلمين
                                            @elseif ($notification->target_type === 'user')
                                                مستخدم محدد
                                            @else
                                                {{ $notification->target_type }}
                                            @endif
                                        </span>
                                    </td>

                                    <td>
                                        {{ $notification->user?->name ?? '-' }}
                                    </td>

                                    <td>
                                        {{ $notification->devices_count }}
                                    </td>

                                    <td>
                                        {{ $notification->successful_count }}
                                    </td>

                                    <td>
                                        {{ $notification->failed_count }}
                                    </td>

                                    <td>
                                        {{ $notification->sent_at?->format('Y-m-d H:i') ?? '-' }}
                                    </td>

                                </tr>

                            @endforeach

                            </tbody>

                        </table>

                    </div>

                    <div class="pagination">
                        {{ $notifications->links() }}
                    </div>

                @else

                    <div class="empty">
                        لا توجد إشعارات مرسلة حتى الآن.
                    </div>

                @endif

            </div>

        </section>

    </main>

</div>

<script>
    const targetRadios = document.querySelectorAll(
        'input[name="target"]'
    );

    const userSelection = document.getElementById(
        'userSelection'
    );

    function updateUserSelection() {

        const selected = document.querySelector(
            'input[name="target"]:checked'
        );

        if (selected && selected.value === 'user') {
            userSelection.style.display = 'block';
        } else {
            userSelection.style.display = 'none';
        }
    }

    targetRadios.forEach(function (radio) {
        radio.addEventListener(
            'change',
            updateUserSelection
        );
    });

    updateUserSelection();
</script>

</body>
</html>