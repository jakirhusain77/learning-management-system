<!DOCTYPE html>
<html>
<head>
    <title>Booking Rescheduled</title>
</head>
<body>
    <h1>Booking Rescheduled</h1>
    <p>Dear {{ $booking->user->name }},</p>
    <p>Your booking with ID {{ $booking->id }} has been rescheduled.</p>
    <p>New Details:</p>
    <ul>
        <li>Date: {{ $booking->new_date }}</li>
        <li>Time: {{ $booking->new_time }}</li>
    </ul>
    <p>Thank you.</p>
</body>
</html>
