<?php

/**** Course Images **********************
// Create connection
$lawsikhoDb = mysqli_connect('192.46.212.145', 'sadmin', '#LSdb051','ls_ecomm_v3');
if ( !$lawsikhoDb ) {
  die("Connection failed: Lawsikho" . mysqli_connect_error());
}

$assignmentPortalDB = mysqli_connect('172.105.35.166', 'devuat', '4UzJV54a$z#gs6K','AssignmentPortalUAT');
if ( !$assignmentPortalDB ) {
  die("Connection failed: AssignmentPotal" . mysqli_connect_error());
}

$sql = "SELECT * FROM tbl_course_plan_type_mapping WHERE status = 'A' GROUP BY course_id";
$result = mysqli_query($lawsikhoDb , $sql);


if ( mysqli_num_rows($result) > 0 ) {
  while($row = mysqli_fetch_assoc($result)) {
    //print_r($row['course_id']);

  	$course_id = $row['course_id'];
  	$ap_id = $row['assignment_portal_course_id'];
    $sql2 = "SELECT * FROM tbl_course_banner WHERE status = 'A' AND course_id = $course_id GROUP BY course_id";
    //echo $sql2;
	$result2 = mysqli_query($lawsikhoDb , $sql2);

	echo $ap_id . " : ";
	if ( mysqli_num_rows($result2) > 0 ) {
		while($row2 = mysqli_fetch_assoc($result2)) {
			//echo $row2['image_name'] ."\n";
			if($row2['image_name']){
				$courseImagePath = "https://lawsikho.com/uploads/banner/thumbs/" .$row2['image_name'] ;
				$sql3 = "UPDATE courses SET image_path = '".$courseImagePath ."' WHERE id = $ap_id";
				echo mysqli_query($assignmentPortalDB , $sql3);
			}
		}
	}
	echo "\n";
  }
} else {
  echo "0 results";
}

mysqli_close($lawsikhoDb);
/*********************** End Course Images ***********************/