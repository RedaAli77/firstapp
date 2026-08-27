<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>تعديل القسم</title>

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
            max-width: 750px;
            margin: auto;

            background: white;
            padding: 30px;

            border-radius: 15px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, .04);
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

        input[type="text"],
        input[type="file"],
        textarea {
            width: 100%;
            padding: 13px;

            border: 1px solid #d1d5db;
            border-radius: 9px;

            font-size: 16px;
            font-family: inherit;

            outline: none;
            background: white;
        }

        input[type="text"]:focus,
        input[type="file"]:focus,
        textarea:focus {
            border-color: #2563eb;

            box-shadow:
                0 0 0 3px rgba(37, 99, 235, .1);
        }

        textarea {
            min-height: 130px;
            resize: vertical;
        }

        .help-text {
            display: block;
            margin-top: 7px;
            font-size: 13px;
            color: #6b7280;
        }

        .current-image-box {
            margin-bottom: 15px;
            padding: 15px;

            background: #f9fafb;

            border: 1px solid #e5e7eb;
            border-radius: 12px;
        }

        .current-image-title {
            margin-bottom: 10px;
            font-size: 14px;
            font-weight: bold;
            color: #374151;
        }

        .current-image {
            display: block;

            width: 180px;
            max-width: 100%;
            height: 120px;

            object-fit: cover;

            border-radius: 10px;
            border: 1px solid #d1d5db;

            background: white;
        }

        .no-image {
            color: #6b7280;
            font-size: 14px;
        }

        .checkbox {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox input {
            width: 18px;
            height: 18px;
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

        .save-btn:hover {
            background: #1d4ed8;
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

        @media (max-width: 900px) {
            .sidebar {
                width: 210px;
            }

            .content {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <h2>
            🎓 الإدارة
        </h2>

        <a href="{{ route('admin.dashboard') }}">
            🏠 الرئيسية
        </a>

        <a
            href="{{ route('admin.categories.index') }}"
            class="active"
        >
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

        <a href="{{ route('admin.chats.index') }}">
            💬 المحادثات
        </a>

    </aside>


    <main class="main">

        <header class="header">

            <h3>
                إدارة الأقسام
            </h3>

            <span>
                {{ auth()->user()->name }}
            </span>

        </header>


        <section class="content">

            <div class="form-card">

                <h1>
                    تعديل القسم
                </h1>


                @if ($errors->any())

                    <div class="error-box">

                        <ul>

                            @foreach ($errors->all() as $error)

                                <li>
                                    {{ $error }}
                                </li>

                            @endforeach

                        </ul>

                    </div>

                @endif


                <form
                    method="POST"
                    action="{{ route('admin.categories.update', $category) }}"
                    enctype="multipart/form-data"
                >

                    @csrf

                    @method('PUT')


                    <div class="form-group">

                        <label for="name">
                            اسم القسم
                        </label>

                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name', $category->name) }}"
                            maxlength="150"
                            required
                            autofocus
                        >

                    </div>


                    <div class="form-group">

                        <label for="description">
                            وصف القسم
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            maxlength="2000"
                        >{{ old('description', $category->description) }}</textarea>

                    </div>


                    <div class="form-group">

                        <label for="image">
                            صورة القسم
                        </label>

                        @if ($category->image)

                            <div class="current-image-box">

                                <div class="current-image-title">
                                    الصورة الحالية
                                </div>

                                <img
                                    src="{{ asset('storage/' . $category->image) }}"
                                    alt="صورة {{ $category->name }}"
                                    class="current-image"
                                >

                            </div>

                        @else

                            <div class="current-image-box">

                                <span class="no-image">
                                    لا توجد صورة حالية لهذا القسم.
                                </span>

                            </div>

                        @endif


                        <input
                            id="image"
                            type="file"
                            name="image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >

                        <span class="help-text">
                            اترك الحقل فارغًا إذا كنت لا تريد تغيير الصورة.
                            الأنواع المسموحة:
                            JPG / JPEG / PNG / WEBP —
                            الحد الأقصى 5MB.
                        </span>

                    </div>


                    <div class="form-group">

                        <label class="checkbox">

                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                {{ old(
                                    'is_active',
                                    $category->is_active
                                ) ? 'checked' : '' }}
                            >

                            <span>
                                القسم فعال
                            </span>

                        </label>

                    </div>


                    <div class="buttons">

                        <button
                            type="submit"
                            class="save-btn"
                        >
                            حفظ التعديلات
                        </button>

                        <a
                            href="{{ route('admin.categories.index') }}"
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