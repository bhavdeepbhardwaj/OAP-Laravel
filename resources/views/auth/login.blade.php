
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

    <form id="login-form" method="POST" action="{{ route('login.authenticate') }}">
        @csrf

        <input type="hidden" id="public-key" value="{{ $publicKey }}">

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
                <img id="captcha-image" src="{{ route('captcha') }}"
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

    <script>
        document.getElementById('refresh-captcha').addEventListener('click', function () {
            document.getElementById('captcha-image').src =
                "{{ route('captcha') }}?t=" + Date.now();
            document.getElementById('captcha').value = '';
        });
    </script>
</body>
</html>
