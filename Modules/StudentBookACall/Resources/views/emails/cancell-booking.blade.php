<!DOCTYPE html>
<html>
<head>
    <title>Booking Cancelled</title>
</head>
<body>
    <h1>Booking Cancelled</h1>
    <p>Dear {{ $booking->user->name }},</p>
    <p>Your booking with ID {{ $booking->id }} has been cancelled.</p>
    <p>Details:</p>
    <ul>
        <li>Date: {{ $booking->date }}</li>
        <li>Time: {{ $booking->time }}</li>
    </ul>
    <p>Thank you.</p>
</body>
</html>
