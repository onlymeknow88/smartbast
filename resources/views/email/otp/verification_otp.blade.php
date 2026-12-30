<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password Anda - DocApp BAPP/BAST</title>
</head>

<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f5f5f5; line-height: 1.6;">
    <div style="width: 100%; max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">

            <!-- Header with Blue Background -->
            <div style="background: #4A90E2; color: white; text-align: center; padding: 30px 20px;">
                <h1 style="margin: 0; font-size: 24px; font-weight: 600;">Verifikasi OTP Anda</h1>
            </div>

            <!-- Main Content -->
            <div style="padding: 40px 30px;">
                <!-- Logo Section -->
                <div style="text-align: center; margin-bottom: 30px;">
                    <img style="width: 120px; height: auto;" src="https://smartbast.example.com/images/Demo%20Geo%20Logo%20-%20Full%20Color%201.png" alt="Demo Logo" />
                </div>

                <p style="margin: 0 0 20px 0; color: #333; font-size: 16px;">Halo,</p>

                <p style="margin: 0 0 20px 0; color: #333; font-size: 16px;">
                    Kami menerima permintaan untuk verifikasi akun Anda di <strong>SMARTBAST/BAPP</strong>.
                </p>

                <p style="margin: 0 0 30px 0; color: #333; font-size: 16px;">
                    Silakan gunakan kode OTP di bawah ini untuk memverifikasi akun Anda:
                </p>

                <!-- OTP Code Section -->
                <div style="text-align: center; margin: 30px 0;">
                    <div style="display: inline-block; background: #4A90E2; color: white; padding: 15px 30px; border-radius: 6px; text-decoration: none; font-size: 18px; font-weight: 600; letter-spacing: 2px;">
                        {{ $otp }}
                    </div>
                </div>

                <p style="margin: 20px 0; color: #666; font-size: 14px;">
                    Jika Anda tidak meminta verifikasi OTP, abaikan email ini. Tautan ini hanya berlaku selama
                    <strong>10 menit</strong>.
                </p>

                <p style="margin: 20px 0 0 0; color: #333; font-size: 16px;">Terima kasih,</p>
                <p style="margin: 5px 0 0 0; color: #333; font-size: 16px; font-weight: 600;">Tim SMARTBAST/BAPP</p>
            </div>

            <!-- Footer -->
            <div style="background: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef;">
                <p style="margin: 0; color: #666; font-size: 12px;">
                    © 2025 Demo Group. All rights reserved.
                </p>
                <p style="margin: 10px 0 0 0; color: #4A90E2; font-size: 12px;">
                    <a href="#" style="color: #4A90E2; text-decoration: none;">Kebijakan Privasi</a> |
                    <a href="#" style="color: #4A90E2; text-decoration: none;">Hubungi Kami</a>
                </p>
            </div>
        </div>
    </div>
</body>

</html>
