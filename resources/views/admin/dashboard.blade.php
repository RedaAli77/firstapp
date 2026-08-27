<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>لوحة الإدارة</title>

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

        /* Sidebar */

        .sidebar {
            width: 260px;
            background: #111827;
            color: white;
            padding: 25px 20px;
        }

        .sidebar h2 {
            margin-top: 0;
            margin-bottom: 35px;
            text-align: center;
        }

        .sidebar a {
            display: block;
            color: #d1d5db;
            text-decoration: none;
            padding: 13px 15px;
            margin-bottom: 8px;
            border-radius: 10px;
        }

        .sidebar a:hover {
            background: #1f2937;
            color: white;
        }

        .sidebar .active {
            background: #2563eb;
            color: white;
        }

        /* Main */

        .main {
            flex: 1;
        }

        /* Header */

        .header {
            background: white;
            padding: 18px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e5e7eb;
        }

        .header h3 {
            margin: 0;
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logout {
            background: #ef4444;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 8px;
            cursor: pointer;
        }

        .logout:hover {
            background: #dc2626;
        }

        /* Content */

        .content {
            padding: 30px;
        }

        .welcome {
            margin-bottom: 30px;
        }

        .welcome h1 {
            margin-bottom: 5px;
        }

        .welcome p {
            color: #6b7280;
        }

        /* Statistics */

        .cards {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(220px, 1fr));

            gap: 20px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.04);
        }

        .card-title {
            color: #6b7280;
            font-size: 15px;
            margin-bottom: 12px;
        }

        .number {
            font-size: 34px;
            font-weight: bold;
        }

        .student {
            border-right: 5px solid #2563eb;
        }

        .teacher {
            border-right: 5px solid #10b981;
        }

        .admin {
            border-right: 5px solid #8b5cf6;
        }

        @media (max-width: 800px) {

            .sidebar {
                width: 200px;
            }

            .content {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <!-- Sidebar -->

    <aside class="sidebar">

        <h2>
            🎓 الإدارة
        </h2>

        <a href="{{ route('admin.dashboard') }}"
           class="active">
            🏠 الرئيسية
        </a>

        <a href="#">
            📂 الأقسام
        </a>

        <a href="#">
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


    <!-- Main -->

    <main class="main">

        <header class="header">

            <h3>
                لوحة الإدارة
            </h3>

            <div class="admin-info">

                <span>
                    {{ auth()->user()->name }}
                </span>

                <form
                    method="POST"
                    action="{{ route('admin.logout') }}">

                    @csrf

                    <button
                        class="logout"
                        type="submit">

                        تسجيل الخروج

                    </button>

                </form>

            </div>

        </header>


        <section class="content">

            <div class="welcome">

                <h1>
                    مرحباً {{ auth()->user()->name }} 👋
                </h1>

                <p>
                    أهلاً بك في لوحة إدارة المنصة التعليمية.
                </p>

            </div>


            <div class="cards">

                <div class="card student">

                    <div class="card-title">
                        عدد الطلاب
                    </div>

                    <div class="number">
                        {{ $studentsCount }}
                    </div>

                </div>


                <div class="card teacher">

                    <div class="card-title">
                        عدد المعلمين
                    </div>

                    <div class="number">
                        {{ $teachersCount }}
                    </div>

                </div>


                <div class="card admin">

                    <div class="card-title">
                        عدد المدراء
                    </div>

                    <div class="number">
                        {{ $adminsCount }}
                    </div>

                </div>

            </div>

        </section>

    </main>

</div>

</body>

</html>