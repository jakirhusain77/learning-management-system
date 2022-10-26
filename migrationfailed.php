<?php

/*********************** End Course Images ***********************/

/**
 * Edmingle
 */

function edmingleMigration()
{
    $assignmentPortalDB = mysqli_connect(
        '172.105.35.166',
        'devuat',
        '4UzJV54a$z#gs6K',
        'AssignmentPortalUAT'
    );
    if (!$assignmentPortalDB) {
        die('Connection failed: AssignmentPotal' . mysqli_connect_error());
    }

    $sql = 'SELECT * FROM students WHERE status = 1';
    $result = mysqli_query($assignmentPortalDB, $sql);

    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            if ($row['email']) {
                echo $row['email'];
                $curl = curl_init();

                curl_setopt_array($curl, [
                    CURLOPT_URL =>
                        'https://lawsikho.edmingle.com/nuSource/api/v1/organization/students?search=' .
                        $row['email'],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                    CURLOPT_HTTPHEADER => [
                        'apikey: c2c1d8a92d91cd58e3ef7e17f262229a',
                        'ORGID: 792'
                    ]
                ]);

                $response = curl_exec($curl);

                curl_close($curl);
                $vals = (array) json_decode($response);
                if ((array) $vals['students']) {
                    $details = (array) $vals['students'][0];

                    $detailss = (array) $vals['page_context'];
                    if ($detailss['total_rows'] != '0') {
                        $sql3 = "UPDATE students SET lms_id = {$details['user_id']}  WHERE id = {$row['id']}";
                        mysqli_query($assignmentPortalDB, $sql3);
                    }
                }
                echo "\n";
            }
        }
    }
}

function edmingleUserMigration()
{
    $assignmentPortalDB = mysqli_connect(
        '172.105.35.166',
        'devuat',
        '4UzJV54a$z#gs6K',
        'AssignmentPortalUAT'
    );
    if (!$assignmentPortalDB) {
        die('Connection failed: AssignmentPotal' . mysqli_connect_error());
    }

    $sql = 'SELECT * FROM users WHERE status = 1';
    $result = mysqli_query($assignmentPortalDB, $sql);

    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            if ($row['email']) {
                echo $row['email'];
                $curl = curl_init();

                curl_setopt_array($curl, [
                    CURLOPT_URL =>
                        'https://lawsikho.edmingle.com/nuSource/api/v1/organization/students?search=' .
                        $row['email'],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                    CURLOPT_HTTPHEADER => [
                        'apikey: f50936a2c928d5bcccf316db606a63f5',
                        'ORGID: 792'
                    ]
                ]);

                $response = curl_exec($curl);

                curl_close($curl);
                $vals = (array) json_decode($response);
                if ((array) $vals['students']) {
                    $details = (array) $vals['students'][0];

                    $detailss = (array) $vals['page_context'];
                    if ($detailss['total_rows'] != '0') {
                        $sql3 = "UPDATE users SET edmingle_id = {$details['user_id']}  WHERE id = {$row['id']}";
                        echo mysqli_query($assignmentPortalDB, $sql3);
                    }
                }
                echo "\n";
            }
        }
    }
}

edmingleUserMigration();
