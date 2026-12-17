
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - OAPFMP</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f4f6f9; color: #333;">

    <div style="max-width: 420px; margin: 80px auto; padding: 30px;
                background: #fff; border-radius: 8px;">

        <h2>Online Application Portal</h2>
        <h3>Reset Password</h3>

        <p>Create a new password for your OAPFMP account.</p>

        @if ($errors->any())
            <div style="color: #b00020; margin-bottom: 15px;">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.reset.store') }}">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <div style="margin: 15px 0;">
                <label for="email">Registered Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    maxlength="255"
                    required
                    autocomplete="email"
                    style="width: 100%; padding: 11px; margin-top: 8px;
                           box-sizing: border-box;"
                >
            </div>

            <div style="margin: 15px 0;">
                <label for="password">New Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    minlength="8"
                    maxlength="16"
                    autocomplete="new-password"
                    style="width: 100%; padding: 11px; margin-top: 8px;
                           box-sizing: border-box;"
                >
            </div>

            <div style="margin: 15px 0;">
                <label for="password_confirmation">Confirm New Password</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    minlength="8"
                    maxlength="16"
                    autocomplete="new-password"
                    style="width: 100%; padding: 11px; margin-top: 8px;
                           box-sizing: border-box;"
                >
            </div>

            <p style="font-size: 13px; color: #666;">
                Password must contain 8–16 characters, including uppercase,
                lowercase, a number and a special character.
            </p>

            <button type="submit"
                    style="width: 100%; padding: 12px; background: #0d6efd;
                           color: white; border: 0; border-radius: 4px;">
                Reset Password
            </button>
        </form>

    </div>

</body>
</html>
