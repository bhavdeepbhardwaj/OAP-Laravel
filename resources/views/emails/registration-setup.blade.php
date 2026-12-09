<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>OAPFMP Registration Confirmation</title>
</head>

<body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6;">

    <h2>Online Application Portal</h2>

    <p>Dear {{ $name }},</p>

    <p>
        Your registration on the Online Application Portal
        (OAPFMP), Ministry of Ports, Shipping and Waterways,
        has been completed successfully.
    </p>

    <p>
        To activate your account and create your login password,
        please click the button below:
    </p>

    <p style="margin: 25px 0;">
        <a href="{{ $setupUrl }}"
            style="background-color: #0d6efd; color: #ffffff;
                  padding: 12px 22px; text-decoration: none;
                  border-radius: 4px; display: inline-block;">
            Set Your Password
        </a>
    </p>

    <p>
        This is a secure, one-time link. It will expire after
        the validity period specified in your registration setup.
    </p>

    <p>
        If you did not initiate this registration, please ignore
        this email.
    </p>

    <p>
        Regards,<br>
        OAPFMP Support Team<br>
        Ministry of Ports, Shipping and Waterways
    </p>

    <hr>

    <small>
        This is an automated email. Please do not reply to this message.
    </small>

</body>

</html>
