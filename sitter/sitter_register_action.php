<?php
session_start();
require_once '../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD']==='POST'){

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $mobile = trim($_POST['mobile']);
    $date_of_birth = trim($_POST['dob']);
    $age = trim($_POST['age']);
    $gender = trim($_POST['gender']);
    $address = trim($_POST['address']);
    $location = trim($_POST['location']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $experience = trim($_POST['experience']);
    $bio = trim($_POST['bio']);
    $experience_details = trim($_POST['experience_details']);
    $worked_before = trim($_POST['worked_before']);
    $pet_types = isset($_POST['pet_types']) ? implode(", ", $_POST['pet_types']) : '';
    $agree = isset($_POST['agree'])?1:0;
    $confirm_truth = isset($_POST['confirm_truth'])?1:0;

    $certificate = $_FILES['certificate'];
    $profile_photo = $_FILES['profile_photo'];
    $id_proof = $_FILES['id_proof'];

    // Password check
    if($password!==$confirm_password){
        $_SESSION['register_error']="Passwords do not match.";
        header("Location: sitter_register.php"); exit();
    }

    // Duplicate email check
    $check = $conn->prepare("SELECT * FROM sitters WHERE email=?");
    $check->execute([$email]);
    if($check->rowCount()>0){
        $_SESSION['register_error']="Email already registered.";
        header("Location: sitter_register.php"); exit();
    }

    $hashed_password = password_hash($password,PASSWORD_DEFAULT);

    // File upload
    $upload_dir='../uploads/sitters/';
    if(!is_dir($upload_dir)) mkdir($upload_dir,0777,true);

    $allowed_types=['image/jpeg','image/png','application/pdf'];
    $max_size=2*1024*1024; // 2MB

    foreach([$certificate,$profile_photo,$id_proof] as $file){
        if(!in_array($file['type'],$allowed_types) || $file['size']>$max_size){
            $_SESSION['register_error']="Invalid file type or size > 2MB.";
            header("Location: sitter_register.php"); exit();
        }
    }

    $cert_name = uniqid("cert_").'_'.$certificate['name'];
    $photo_name = uniqid("photo_").'_'.$profile_photo['name'];
    $id_name = uniqid("idproof_").'_'.$id_proof['name'];

    if(move_uploaded_file($certificate['tmp_name'],$upload_dir.$cert_name) &&
       move_uploaded_file($profile_photo['tmp_name'],$upload_dir.$photo_name) &&
       move_uploaded_file($id_proof['tmp_name'],$upload_dir.$id_name)){

        try{
            $stmt=$conn->prepare("INSERT INTO sitters
              (full_name,email,mobile,date_of_birth,age,gender,address,location,password,experience,pet_types,bio,experience_details,worked_before,certificate_path,profile_photo_path,id_proof_path,status)
              VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $full_name,$email,$mobile,$date_of_birth,$age,$gender,$address,$location,
                $hashed_password,$experience,$pet_types,$bio,$experience_details,$worked_before,
                $cert_name,$photo_name,$id_name,'pending'
            ]);
            header("Location: sitter_register_success.php");
            exit();
        }catch(Exception $e){
            $_SESSION['register_error']="Database error: ".$e->getMessage();
            header("Location: sitter_register.php"); exit();
        }

    }else{
        $_SESSION['register_error']="File upload failed.";
        header("Location: sitter_register.php"); exit();
    }

}
?>
