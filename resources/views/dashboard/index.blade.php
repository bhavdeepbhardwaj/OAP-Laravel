
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OAP Dashboard</title>
</head>
<body>

    <h1>Online Application Portal</h1>

    <h2>{{ $dashboardTitle }}</h2>

    <p>Welcome, {{ $user->username }}.</p>

    <p>Dashboard Action: {{ $dashboardAction }}</p>

    <p>You have successfully logged in.</p>


    <form method="POST" action="{{ route('logout') }}">
    @csrf

    <button type="submit">
        Logout
    </button>
</form>

</body>
</html>
