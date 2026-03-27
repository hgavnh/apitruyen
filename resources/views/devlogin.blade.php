<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AdminCP - Đăng nhập</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
        }
        .login-card {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(51, 65, 85, 0.5);
            border-radius: 1.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        .input-field {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid #334155;
            color: #f1f5f9;
            border-radius: 0.75rem;
            padding: 0.875rem 1rem 0.875rem 3rem;
            width: 100%;
            font-size: 0.95rem;
            transition: all 0.3s;
            outline: none;
        }
        .input-field:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }
        .input-field::placeholder { color: #64748b; }
        .login-btn {
            background: linear-gradient(135deg, #3b82f6 0%, #6366f1 100%);
            color: white;
            padding: 0.875rem;
            border-radius: 0.75rem;
            width: 100%;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
        }
        .login-btn:hover { transform: translateY(-1px); box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.4); }
        .login-btn:active { transform: translateY(0); }
        .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>
    <div class="login-card w-full max-w-md p-10">
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 mb-4">
                <i class="fa-solid fa-rocket text-white text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-white">AdminCP Dashboard</h1>
            <p class="text-slate-400 text-sm mt-1">Đăng nhập để tiếp tục</p>
        </div>

        <!-- Error Message -->
        @if(session('error'))
        <div class="bg-red-900/30 border border-red-800 text-red-300 px-4 py-3 rounded-xl mb-6 text-sm flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ session('error') }}
        </div>
        @endif

        <!-- Login Form -->
        <form method="POST" action="/admincp/login">
            @csrf
            <div class="space-y-5">
                <!-- Username -->
                <div class="relative">
                    <i class="fa-solid fa-user input-icon"></i>
                    <input type="text" name="username" class="input-field" placeholder="Tên đăng nhập" required autofocus value="{{ old('username') }}">
                </div>

                <!-- Password -->
                <div class="relative">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" name="password" class="input-field" placeholder="Mật khẩu" required>
                </div>

                <!-- Submit -->
                <button type="submit" class="login-btn">
                    <i class="fa-solid fa-right-to-bracket mr-2"></i> Đăng nhập
                </button>
            </div>
        </form>

        <p class="text-center text-slate-500 text-xs mt-6">Chỉ dành cho quản trị viên</p>
    </div>
</body>
</html>
