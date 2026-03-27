<!DOCTYPE html>
<html>
<head>
    <style>
        .container { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px; }
        .header { text-align: center; border-bottom: 2px solid #E94E2C; padding-bottom: 10px; }
        .content { padding: 20px 0; }
        .password-box { background: #f9f9f9; padding: 15px; border-radius: 8px; text-align: center; font-size: 24px; font-weight: bold; color: #E94E2C; letter-spacing: 2px; border: 1px dashed #E94E2C; }
        .footer { font-size: 12px; color: #777; text-align: center; margin-top: 20px; border-top: 1px solid #eee; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 style="color: #E94E2C;">Truyện 247 - Khôi phục mật khẩu</h2>
        </div>
        <div class="content">
            <p>Chào bạn,</p>
            <p>Yêu cầu khôi phục mật khẩu cho tài khoản <strong>{{ $username }}</strong> đã được xử lý thành công.</p>
            <p>Mật khẩu đăng nhập mới của bạn là:</p>
            <div class="password-box">{{ $new_password }}</div>
            <p>Vui lòng sử dụng mật khẩu này để đăng nhập và nên thay đổi lại trong phần cài đặt để bảo mật thông tin.</p>
            <p>Nếu bạn không thực hiện yêu cầu này, hãy liên hệ ngay với quản trị viên.</p>
        </div>
        <div class="footer">
            <p>Đây là email tự động, vui lòng không trả lời email này.<br>&copy; 2026 Truyện 247 Team</p>
        </div>
    </div>
</body>
</html>
