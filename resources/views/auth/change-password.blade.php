<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>OAP - Change Password</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        #password-change-form input[type="password"] {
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

        #password-change-form button {
            padding: 9px 18px;
            cursor: pointer;
        }

        #password-change-form input:focus {
            outline: 2px solid #2563eb;
            border-color: #2563eb;
        }
    </style>

</head>

<body>

    <h2>Online Application Portal</h2>
    <h3>Change Password</h3>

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
        id="password-change-form"
        method="POST"
        action="{{ route('password.update') }}">
        @csrf

        <input
            type="hidden"
            id="public-key"
            value="{{ $publicKey }}">

        <input
            type="hidden"
            name="key_id"
            value="{{ $keyId }}">

        <div>
            <label for="current-password">Current Password</label>
            <input
                type="password"
                id="current-password"
                name="current_password"
                autocomplete="current-password"
                required>
        </div>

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

        <button type="submit">Change Password</button>
    </form>

</body>

</html>
