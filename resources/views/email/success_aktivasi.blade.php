<table style="font-family: Arial, sans-serif; border-collapse: collapse; width: 100%; max-width: 500px;">
    <tr>
        <td style="padding: 16px 0; text-align: center;">
            <img src="#" alt="Demo Logo" style="width: 150px; height: auto;">
        </td>
    </tr>
    <tr>
        <td style="padding: 8px 0;">
            <h3 style="margin: 0; color: #05374D;">Aktivasi Email berhasil Demo SmartBAST/BAPP</h3>
        </td>
    </tr>
    <tr>
        <td style="padding: 16px 0;">
            <table style="width: 100%; border: 1px solid #eee; background: #f9f9f9;">
                <tr>
                    <td style="padding: 8px; width: 100px;">Name</td>
                    <td style="padding: 8px; width: 10px;">:</td>
                    <td style="padding: 8px;">{{ $user->name }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px;">Email</td>
                    <td style="padding: 8px;">:</td>
                    <td style="padding: 8px;">{{ $user->email }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px;">Department</td>
                    <td style="padding: 8px;">:</td>
                    <td style="padding: 8px;">{{ $user->department ?? '-' }}</td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td>
            Please click here for <a href="{{ rtrim(config('app.url'), '/') }}" target="_blank">SmartBAST/BAPP Login</a>.
        </td>
    </tr>
</table>
