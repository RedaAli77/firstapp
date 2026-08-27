<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>محادثة الكورس</title>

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
            margin-bottom: 20px;
        }

        .back-btn {
            background: #e5e7eb;
            color: #374151;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 9px;
        }

        .course-info {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
        }

        .course-info h2 {
            margin-top: 0;
        }

        .chat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
        }

        .messages {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .message {
            max-width: 75%;
            padding: 14px 16px;
            border-radius: 14px;
        }

        .teacher-message {
            background: #dbeafe;
            align-self: flex-start;
        }

        .student-message {
            background: #dcfce7;
            align-self: flex-end;
        }

        .unknown-message {
            background: #f3f4f6;
            align-self: center;
        }

        .sender {
            font-weight: bold;
            margin-bottom: 6px;
        }

        .text {
            line-height: 1.7;
            white-space: pre-wrap;
        }

        .meta {
            margin-top: 8px;
            font-size: 12px;
            color: #6b7280;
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

            <h3>
                محادثة الكورس
            </h3>

            <span>
                {{ auth()->user()->name }}
            </span>

        </header>

        <section class="content">

            <div class="top-bar">

                <h1>
                    {{ $course->title }}
                </h1>

                <a
                    href="{{ route('admin.chats.index') }}"
                    class="back-btn"
                >
                    رجوع للمحادثات
                </a>

            </div>

            <div class="course-info">

                <h2>
                    معلومات الكورس
                </h2>

                <p>
                    <strong>المعلم:</strong>
                    {{ $course->teacher?->name ?? '-' }}
                </p>

                <p>
                    <strong>رقم المعلم:</strong>
                    <span dir="ltr">
                        {{ $course->teacher?->phone ?? '-' }}
                    </span>
                </p>

                <p>
                    <strong>عدد الرسائل:</strong>
                    {{ $messages->total() }}
                </p>

            </div>

            <div class="chat-card">

                @if ($messages->count() > 0)

                    <div class="messages">

                        @foreach ($messages as $message)

                            @php
                                $isTeacher =
                                    $message->sender_id === $course->teacher_id;

                                $messageClass =
                                    $isTeacher
                                        ? 'teacher-message'
                                        : 'student-message';
                            @endphp

                            <div class="message {{ $messageClass }}">

                                <div class="sender">

                                    @if ($isTeacher)
                                        👨‍🏫
                                    @else
                                        👨‍🎓
                                    @endif

                                    {{ $message->sender?->name ?? 'مستخدم غير معروف' }}

                                </div>

                                <div class="text">
                                    {{ $message->message }}
                                </div>

                                <div class="meta">

                                    <span dir="ltr">
                                        {{ $message->sender?->phone ?? '-' }}
                                    </span>

                                    |

                                    {{ $message->sent_at?->format('Y-m-d H:i:s') ?? '-' }}

                                </div>

                            </div>

                        @endforeach

                    </div>

                    <div class="pagination">
                        {{ $messages->links() }}
                    </div>

                @else

                    <div class="empty">
                        لا توجد رسائل في هذا الكورس.
                    </div>

                @endif

            </div>

        </section>

    </main>

</div>

</body>
</html>