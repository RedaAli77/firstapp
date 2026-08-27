<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>تسجيل دخول الإدارة</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;

            display: flex;
            justify-content: center;
            align-items: center;

            font-family: Tahoma, Arial, sans-serif;

            background: #f3f4f6;
        }

        .login-card {
            width: 420px;
            max-width: 92%;

            background: #ffffff;

            padding: 35px;

            border-radius: 18px;

            box-shadow:
                0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .logo {
            width: 70px;
            height: 70px;

            margin: 0 auto 20px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: #2563eb;

            border-radius: 18px;

            font-size: 35px;
        }

        h1 {
            margin: 0 0 10px;

            text-align: center;

            color: #111827;
        }

        .description {
            margin-bottom: 30px;

            text-align: center;

            color: #6b7280;
        }

        label {
            display: block;

            margin-bottom: 8px;

            color: #374151;

            font-weight: bold;
        }

        input {
            width: 100%;

            padding: 14px;

            margin-bottom: 20px;

            border: 1px solid #d1d5db;

            border-radius: 10px;

            font-size: 16px;

            outline: none;
        }

        input:focus {
            border-color: #2563eb;

            box-shadow:
                0 0 0 3px rgba(37, 99, 235, 0.10);
        }

        button {
            width: 100%;

            padding: 14px;

            border: none;

            border-radius: 10px;

            background: #2563eb;

            color: white;

            font-size: 16px;
            font-weight: bold;

            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .error {
            margin-bottom: 20px;

            padding: 12px;

            border-radius: 10px;

            background: #fee2e2;

            color: #991b1b;
        }

        .success {
            margin-bottom: 20px;

            padding: 12px;

            border-radius: 10px;

            background: #dcfce7;

            color: #166534;
        }

        .security {
            margin-top: 20px;

            text-align: center;

            color: #9ca3af;

            font-size: 13px;
        }
    </style>
</head>

<body>

<div class="login-card">

    <div class="logo">
        🎓
    </div>

    <h1>
        لوحة الإدارة
    </h1>

    <div class="description">
        أدخل رقم هاتف الأدمن لإرسال رمز التحقق
    </div>


    {{-- رسائل الأخطاء --}}

    @if ($errors->any())

        <div class="error">

            {{ $errors->first() }}

        </div>

    @endif


    {{-- رسالة النجاح --}}

    @if (session('success'))

        <div class="success">

            {{ session('success') }}

        </div>

    @endif


    {{-- نموذج تسجيل الدخول --}}

    <form
        method="POST"
        action="{{ route('admin.send-otp') }}">

        @csrf


        <label for="phone">
            رقم الهاتف
        </label>


        <input
            id="phone"
            type="text"
            name="phone"
            value="{{ old('phone') }}"
            placeholder="07xxxxxxxxx"
            maxlength="20"
            autocomplete="tel"
            required
            autofocus
        >


        <button type="submit">

            إرسال رمز التحقق

        </button>

    </form>


    <div class="security">

        🔒 دخول آمن باستخدام OTP

    </div>

</div>

</body>

</html>