<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f4f4; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">

    <div style="max-width: 600px; margin: 30px auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);">

        <!-- Header -->
        <div style="background-color: #2563eb; color: white; text-align: center; padding: 30px 20px;">
            <h1 style="margin: 0; font-size: 24px;">Reset Password Anda</h1>
        </div>

        <!-- Content -->
        <div style="padding: 30px; color: #333333; line-height: 1.6;">

            <p style="margin: 0 0 20px;">Halo,</p>

            <p style="margin: 0 0 20px;">
                Kami menerima permintaan untuk mereset password akun Anda di <strong>SMARTBAST/BAPP</strong>.
            </p>

            <p style="margin: 0 0 20px;">Silakan klik tombol di bawah ini untuk membuat password baru:</p>

            <div style="text-align: center; margin: 20px 0;">
                <a href="{{ $resetUrl }}"
                   style="display: inline-block; background-color: #2563eb; color: white !important; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: bold;">
                   Reset Password
                </a>
            </div>

            <p style="margin: 0 0 20px;">
                Jika Anda tidak meminta reset password, abaikan email ini. Tautan ini hanya berlaku selama 60 menit.
            </p>

            <p style="margin: 0 0 20px;">
                Terima kasih,<br>
                Tim SMARTBAST/BAPP
            </p>

        </div>

        <!-- Footer -->
        <div style="text-align: center; padding: 20px; font-size: 12px; color: #777777; background-color: #f9f9f9; border-top: 1px solid #eeeeee;">
            &copy; {{ date('Y') }} Demo Group. All rights reserved.<br>
            <a href="#" style="color: #2563eb; text-decoration: none;">Kebijakan Privasi</a> |
            <a href="#" style="color: #2563eb; text-decoration: none;">Hubungi Kami</a>
        </div>

    </div>

</body>
</html>
