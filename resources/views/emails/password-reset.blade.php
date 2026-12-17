<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>OAPFMP Password Reset</title>
</head>

<body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6;">

    <h2>Online Application Portal</h2>

    <p>Dear {{ $name }},</p>

    <p>
        We received a request to reset the password associated
        with your Online Application Portal (OAPFMP) account,
        Ministry of Ports, Shipping and Waterways.
    </p>

    <p>
        To reset your password, please click the button below:
    </p>

    <p style="margin: 25px 0;">
        <a href="{{ $resetUrl }}"
            style="background-color: #0d6efd; color: #ffffff;
                  padding: 12px 22px; text-decoration: none;
                  border-radius: 4px; display: inline-block;">
            Reset Your Password
        </a>
    </p>

    <p>
        This is a secure, one-time link and will expire after
        60 minutes.
    </p>

    <p>
        If you did not request a password reset, please ignore
        this email. Your existing password will remain unchanged.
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
