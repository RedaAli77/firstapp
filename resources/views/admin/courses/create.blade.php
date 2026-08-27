<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>إضافة كورس</title>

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
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .content {
            padding: 30px;
        }

        .form-card {
            max-width: 800px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
        }

        .form-card h1 {
            margin-top: 0;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input,
        textarea,
        select {
            width: 100%;
            padding: 13px;
            border: 1px solid #d1d5db;
            border-radius: 9px;
            font-size: 16px;
            font-family: inherit;
            outline: none;
            background: white;
        }

        input:focus,
        textarea:focus,
        select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .1);
        }

        textarea {
            min-height: 140px;
            resize: vertical;
        }

        .buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        .save-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 9px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .cancel-btn {
            background: #e5e7eb;
            color: #374151;
            padding: 12px 22px;
            border-radius: 9px;
            text-decoration: none;
        }

        .error-box {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
        }

        .error-box ul {
            margin: 0;
            padding-right: 20px;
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

            <div class="form-card">

                <h1>إضافة كورس جديد</h1>

                @if ($errors->any())
                    <div class="error-box">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.courses.store') }}">

                    @csrf

                    <div class="form-group">
                        <label for="category_id">
                            القسم
                        </label>

                        <select
                            id="category_id"
                            name="category_id"
                            required
                        >
                            <option value="">
                                اختر القسم
                            </option>

                            @foreach ($categories as $category)

                                <option
                                    value="{{ $category->id }}"
                                    {{ old('category_id') == $category->id ? 'selected' : '' }}
                                >
                                    {{ $category->name }}
                                </option>

                            @endforeach

                        </select>
                    </div>

                    <div class="form-group">
                        <label for="teacher_id">
                            المعلم
                        </label>

                        <select
                            id="teacher_id"
                            name="teacher_id"
                            required
                        >
                            <option value="">
                                اختر المعلم
                            </option>

                            @foreach ($teachers as $teacher)

                                <option
                                    value="{{ $teacher->id }}"
                                    {{ old('teacher_id') == $teacher->id ? 'selected' : '' }}
                                >
                                    {{ $teacher->name }} - {{ $teacher->phone }}
                                </option>

                            @endforeach

                        </select>
                    </div>

                    <div class="form-group">
                        <label for="title">
                            اسم الكورس
                        </label>

                        <input
                            id="title"
                            type="text"
                            name="title"
                            value="{{ old('title') }}"
                            maxlength="200"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="description">
                            وصف الكورس
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            maxlength="5000"
                        >{{ old('description') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="price">
                            السعر
                        </label>

                        <input
                            id="price"
                            type="number"
                            name="price"
                            value="{{ old('price', 0) }}"
                            min="0"
                            step="0.01"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="status">
                            حالة الكورس
                        </label>

                        <select
                            id="status"
                            name="status"
                            required
                        >

                            <option
                                value="draft"
                                {{ old('status') === 'draft' ? 'selected' : '' }}
                            >
                                مسودة
                            </option>

                            <option
                                value="published"
                                {{ old('status') === 'published' ? 'selected' : '' }}
                            >
                                منشور
                            </option>

                            <option
                                value="inactive"
                                {{ old('status') === 'inactive' ? 'selected' : '' }}
                            >
                                غير فعال
                            </option>

                        </select>
                    </div>

                    <div class="buttons">

                        <button
                            type="submit"
                            class="save-btn"
                        >
                            حفظ الكورس
                        </button>

                        <a
                            href="{{ route('admin.courses.index') }}"
                            class="cancel-btn"
                        >
                            إلغاء
                        </a>

                    </div>

                </form>

            </div>

        </section>

    </main>

</div>

</body>
</html>