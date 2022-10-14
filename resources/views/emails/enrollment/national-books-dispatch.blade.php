<!doctype html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport'
          content='width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0'>
    <meta http-equiv='X-UA-Compatible' content='ie=edge'>
    <title>Books Dispatch list</title>
</head>
<body>
<div>
    <p>
        Hello,
    </p>
    <p>Please check the attachment file.</p>
    <p>The following studnet does not have Complete Address:</p>
    @foreach($studentsWithoutAddress as $student)
        <p>Name: {{ $student['full_name'] }}, Email: {{ $student['email'] }}</p>
    @endforeach
</div>
</body>
</html>
