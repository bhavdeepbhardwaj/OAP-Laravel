<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>OAP - Login</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        #login-form input[type="text"],
        #login-form input[type="password"] {
            display: block;
            width: 280px;
            height: 38px;
            padding: 8px;
            margin: 6px 0 12px;
            border: 1px solid #999;
            background: #fff;
            color: #222;
            box-sizing: border-box;
        }

        #captcha-image {
            display: block;
            margin: 8px 0;
        }

        #refresh-captcha {
            display: inline-block;
            padding: 6px 12px;
            margin-left: 8px;
            background-color: #007bff;
            color: #fff;
            border: none;
            cursor: pointer;
        }
    </style>

</head>

<body>
    <h2>Online Application Portal</h2>
    <h3>Login</h3>

    {{-- Registration / General Error Messages --}}
    @if ($errors->has('registration'))
    <div style="color: #dc3545; margin: 10px 0;">
        {{ $errors->first('registration') }}
    </div>
    @endif

    @if ($errors->any() && ! $errors->has('registration'))
    <div style="color: #dc3545; margin: 10px 0;">
        @foreach ($errors->all() as $error)
        <div>{{ $error }}</div>
        @endforeach
    </div>
    @endif

    @if (session('status'))
    <div style="color: #198754; margin: 10px 0;">
        {{ session('status') }}
    </div>
    @endif

    <form id="login-form" method="POST" action="{{ route('login.authenticate') }}">
        @csrf

        <input type="hidden" id="public-key" value="{{ $publicKey }}">
        <input type="hidden" name="key_id" value="{{ $keyId }}">

        <div>
            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                maxlength="100" autocomplete="username" required>
        </div>

        <div>
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                autocomplete="current-password" required>
        </div>

        <div>
            <label for="captcha">Enter CAPTCHA</label>
            <div>
                <img id="captcha-image" src="{{ route('captcha', ['key_id' => $keyId]) }}"
                    alt="CAPTCHA" width="180" height="55">
                <button type="button" id="refresh-captcha">
                    Refresh CAPTCHA
                </button>
            </div>
            <input type="text" id="captcha" name="captcha"
                maxlength="6" autocomplete="off" required>
        </div>

        <button type="submit">Login</button>
    </form>

    <div style="margin-top: 15px;">
        <a href="{{ route('password.request') }}">
            Forgot Password?
        </a>
    </div>

    <script>
        document.getElementById('refresh-captcha').addEventListener('click', function() {
            document.getElementById('captcha-image').src =
                    "{{ route('captcha', ['key_id' => $keyId]) }}&t=" + Date.now();
            document.getElementById('captcha').value = '';
        });
    </script>
</body>

</html>
