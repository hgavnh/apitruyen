<!DOCTYPE html>
<html>
<head>
    <style>
        .container { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 25px; border: 1px solid #e0e0e0; border-radius: 12px; background-color: #ffffff; }
        .header { text-align: center; margin-bottom: 30px; }
        .logo { color: #E94E2C; font-size: 28px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
        .content { padding: 10px 0; }
        .otp-box { background: #fff5f2; border: 2px dashed #E94E2C; padding: 20px; border-radius: 10px; text-align: center; margin: 25px 0; }
        .otp-code { font-size: 42px; font-weight: 800; color: #E94E2C; letter-spacing: 10px; margin: 0; }
        .expiry-note { font-size: 13px; color: #666; margin-top: 10px; }
        .footer { font-size: 12px; color: #999; text-align: center; margin-top: 30px; border-top: 1px solid #f0f0f0; padding-top: 20px; }
        .highlight { color: #E94E2C; font-weight: 600; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">Truyện 247</div>
            <p style="color: #666; font-size: 14px;">Mã xác thực khôi phục mật khẩu</p>
        </div>
        <div class="content">
            <p>Xin chào <span class="highlight">{{ $username }}</span>,</p>
            <p>Chúng tôi nhận được yêu cầu lấy lại mật khẩu cho tài khoản của bạn. Để đảm bảo an toàn, vui lòng sử dụng mã xác thực dưới đây để hoàn tất quá trình:</p>
            
            <div class="otp-box">
                <p class="otp-code">{{ $otp }}</p>
                <p class="expiry-note">Mã này sẽ hết hạn sau <span class="highlight">10 phút</span>.</p>
            </div>
            
            <p><strong>Lưu ý:</strong> Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email. Mật khẩu của bạn vẫn sẽ được giữ nguyên và bảo mật.</p>
            <p>Trân trọng,<br><span class="highlight">Đội ngũ Truyện 247</span></p>
        </div>
        <div class="footer">
            <p>Đây là tin nhắn tự động. Vui lòng không trả lời trực tiếp email này.</p>
            <p>&copy; 2026 Truyện 247 Team</p>
        </div>
    </div>
</body>
</html>
