
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - OAPFMP</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f4f6f9; color: #333;">

    <div style="max-width: 420px; margin: 80px auto; padding: 30px;
                background: #fff; border-radius: 8px;">

        <h2>Online Application Portal</h2>
        <h3>Forgot Password</h3>

        <p>Enter your registered email address to receive a password reset link.</p>

        @if (session('status'))
            <div style="padding: 12px; background: #e8f5e9; color: #256029;">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div style="color: #b00020; margin-bottom: 15px;">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <div style="margin: 20px 0;">
                <label for="email">Registered Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    maxlength="255"
                    required
                    autocomplete="email"
                    style="width: 100%; padding: 11px; margin-top: 8px;
                           box-sizing: border-box;"
                >
            </div>

            <button type="submit"
                    style="width: 100%; padding: 12px; background: #0d6efd;
                           color: white; border: 0; border-radius: 4px;">
                Send Reset Link
            </button>
        </form>

        <p style="margin-top: 20px;">
            <a href="{{ route('login') }}">Back to Login</a>
        </p>

    </div>

</body>
</html>
