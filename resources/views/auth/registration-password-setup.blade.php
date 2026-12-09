<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>OAP - Set Password</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        #registration-password-form input[type="password"] {
            display: block;
            width: 280px;
            height: 38px;
            padding: 8px;
            margin: 6px 0 16px;
            border: 1px solid #999;
            border-radius: 4px;
            background: #fff;
            color: #222;
            box-sizing: border-box;
        }

        #registration-password-form button {
            padding: 9px 18px;
            cursor: pointer;
        }

        #registration-password-form input:focus {
            outline: 2px solid #2563eb;
            border-color: #2563eb;
        }
    </style>
</head>

<body>

    <h2>Online Application Portal</h2>
    <h3>Set Your Password</h3>

    <p>
        Create a password to complete your registration.
        This link is valid for 30 minutes and can be used only once.
    </p>

    @if ($errors->any())
    <div>
        <ul>
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form
        id="registration-password-form"
        method="POST"
        action="{{ route('registration.password.store', ['token' => $token]) }}">
        @csrf

        <div>
            <label for="new-password">New Password</label>
            <input
                type="password"
                id="new-password"
                name="new_password"
                autocomplete="new-password"
                required>
        </div>

        <div>
            <label for="new-password-confirmation">
                Confirm New Password
            </label>
            <input
                type="password"
                id="new-password-confirmation"
                name="new_password_confirmation"
                autocomplete="new-password"
                required>
        </div>

        <p>
            Password must be 8–16 characters and contain uppercase,
            lowercase, number and special character.
        </p>

        <button type="submit">Set Password</button>
    </form>

</body>

</html>
