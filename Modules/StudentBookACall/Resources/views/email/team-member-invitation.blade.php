<!DOCTYPE html>
<html>
<head>
    <title>Team Invitation</title>
</head>
<body>
    <h1>You have been invited to join the team: {{ $team }}</h1>
    <p>Click the link below to accept the invitation:</p>
    <a href="{{ $acceptUrl }}">Accept Invitation</a>
</body>
</html>
