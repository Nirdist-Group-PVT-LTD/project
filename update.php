<?php session_start();
include "./connection.php";

if(isset($_POST['submit'])){
    $id = $_POST['id'];
    $name = $_POST['name'];
    $address = $_POST['address'];
    $photo = $_FILES['photo'];


    $sql = ""; 

    if($photo != ''){
        $photo_size = $photo['size'];
        $photo_name = $photo['name']; 
        $photo_tmp = $photo['tmp_name'];
        move_uploaded_file($photo_tmp, "./public/" . $photo_name);

        $sql = "UPDATE tbl_users SET fullname='$name', address='$address', photo='$photo_name' where id=$id";
    }
    else{
         $sql = "UPDATE tbl_users SET fullname='$name', address='$address' WHERE id=$id";
    }
    $res = mysqli_query($conn, $sql);
    if($res) $_SESSION['message'] = "User Updated Successfully";
    else $_SESSION['message'] = "Error in Updating User";
}
header("Location: list.php");