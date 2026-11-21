    <?php include('config/setup.php');?>

<?php
$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$userid = isset($_GET['userid']) ? trim($_GET['userid']) : '';

$valid_user = null;
$token_error = '';

if (!empty($token)) {
    $safe_token = mysqli_real_escape_string($config, $token);
    $chk_q = mysqli_query($config, "SELECT * FROM customer_master WHERE reset_token='$safe_token' LIMIT 1");
    if ($chk_q && mysqli_num_rows($chk_q) > 0) {
        $found = mysqli_fetch_array($chk_q);
        $created_time = !empty($found['reset_token_created_at']) ? strtotime($found['reset_token_created_at']) : 0;
        // Token valid for 24 hours (86400 seconds)
        if ($created_time && (time() - $created_time) > 86400) {
            $token_error = 'This password reset link has expired. Please request a new one.';
        } else {
            $valid_user = $found;
        }
    } else {
        $token_error = 'Invalid or previously used password reset link.';
    }
} elseif (!empty($userid)) {
    // Backward compatibility for existing links with ?userid=
    $safe_uid = mysqli_real_escape_string($config, $userid);
    $chk_q = mysqli_query($config, "SELECT * FROM customer_master WHERE Customer_Id='$safe_uid' LIMIT 1");
    if ($chk_q && mysqli_num_rows($chk_q) > 0) {
        $valid_user = mysqli_fetch_array($chk_q);
    } else {
        $token_error = 'Invalid user link.';
    }
}

if(isset($_POST['customer_password_change']))
{ 
    $post_token = isset($_POST['token']) ? trim($_POST['token']) : '';
    $post_id = isset($_POST['id']) ? trim($_POST['id']) : '';

    $target_id = 0;
    if (!empty($post_token)) {
        $safe_post_tok = mysqli_real_escape_string($config, $post_token);
        $chk_q = mysqli_query($config, "SELECT * FROM customer_master WHERE reset_token='$safe_post_tok' LIMIT 1");
        if ($chk_q && mysqli_num_rows($chk_q) > 0) {
            $row = mysqli_fetch_array($chk_q);
            $target_id = $row['Customer_Id'];
        }
    } elseif (!empty($post_id)) {
        $target_id = intval($post_id);
    }

    if($target_id > 0 && !empty($_POST['new_password']))
    {
        $new_password = stripslashes($_POST['new_password']);
        $new_EncryptPassword = md5($new_password);
        $passcustediton = date('Y-m-d');
        
        // Update password and invalidate the token so it cannot be reused
        $sql = "UPDATE customer_master SET Customer_Password='".($new_EncryptPassword)."', Customer_Registred_on='$passcustediton', reset_token=NULL, reset_token_created_at=NULL WHERE Customer_Id='".$target_id."'";
        $update_customer = mysqli_query($config, $sql);

        unset($_COOKIE['$session__password']);
        unset($_COOKIE["member_password"]);

        echo "<script>
            alert('Your Password has been reset successfully. Please login to your app.');
            window.location.href = 'signin.php';
        </script>";
        exit;
    } else {
        echo "<script>alert('Invalid request or password empty. Please try again.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
   <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
      <meta name="description" content="">
      <meta name="author" content="">
      <link rel="icon" type="image/png" href="<?php 
            
            $inro_logo=mysqli_query($config,"select Logo_Path,logo_status from lee_master");
            while($logo=mysqli_fetch_array($inro_logo))
            {
                 $logstatus=$logo[1];
if($logstatus == 1)
{
	
	 $ms=substr($logo[0],3);
				  echo  $ms;
	
     
}else{
    echo "../../photos/logo/no_logo.png";

}

            }
            
            ?>">
      <title><?php 
            
            $leename=mysqli_query($config,"select Name,Name_status from lee_master");
            while($lee=mysqli_fetch_array($leename))
            {
                 $namestatus=$lee[1];
if($namestatus == 1)
{
    echo  $lee[0];
}else{
    echo "Need Name";

}

            }
            
            ?></title>
      <!-- Slick Slider -->
      <link rel="stylesheet" type="text/css" href="vendor/slick/slick.min.css"/>
      <link rel="stylesheet" type="text/css" href="vendor/slick/slick-theme.min.css"/>
      <!-- Icofont Icon-->
      <link href="vendor/icons/icofont.min.css" rel="stylesheet" type="text/css">
      <!-- Bootstrap core CSS -->
      <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
      <!-- Custom styles for this template -->
      <link href="css/style.css" rel="stylesheet">
      <!-- Sidebar CSS -->
      <link href="vendor/sidebar/demo.css" rel="stylesheet">
   </head>
   <body>
      <div class="theme-switch-wrapper">
         <label class="theme-switch" for="checkbox">
            <input type="checkbox" id="checkbox" />
            <div class="slider round"></div>
            <i class="icofont-moon"></i>
         </label>
         <em>Enable Dark Mode!</em>
      </div>
      <!-- <div class="osahan-help">
         <div class="p-3 border-bottom">
            <div class="d-flex align-items-center">
               <a class="font-weight-bold text-success text-decoration-none" href="edit_profile.php">
               <i class="icofont-rounded-left back-page"></i></a>
               <h6 class="font-weight-bold m-0 ml-3">Change Password</h6>
               <a class="toggle ml-auto" href="#"><i class="icofont-navigation-menu"></i></a>
            </div>
         </div>
      </div> -->
      <div id="edit_profile">
         <div class="p-3">
            <?php if (!empty($token_error)) { ?>
                <div class="alert alert-danger text-center">
                    <p class="mb-2 font-weight-bold"><?php echo htmlspecialchars($token_error); ?></p>
                    <a href="forgetpassword.php" class="btn btn-sm btn-primary">Request New Link</a>
                </div>
            <?php } elseif ($valid_user) { ?>
                <form action="forget_change_password.php" method="post">
                    <div class="form-group">
                        <label for="exampleInputNEWPassword1">New Password for <strong><?php echo htmlspecialchars($valid_user['Customer_Mail_id']); ?></strong></label>
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($valid_user['Customer_Id']); ?>">

                        <input type="password" placeholder="Enter New Password" name="new_password" class="form-control" id="exampleInputNEWPassword1" required minlength="4">
                    </div>
                    <div class="text-center">
                        <button type="submit" class="btn btn-success btn-block btn-lg" name="customer_password_change">Save Changes</button>
                    </div>
                </form>
            <?php } else { ?>
                <div class="alert alert-warning text-center">
                    <p class="mb-2">No reset token provided.</p>
                    <a href="forgetpassword.php" class="btn btn-sm btn-primary">Forgot Password</a>
                </div>
            <?php } ?>
         </div>
      </div>
      
<?php include('menu.php');?>
	  <!-- Bootstrap core JavaScript -->
      <script src="vendor/jquery/jquery.min.js"></script>
      <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
      <!-- slick Slider JS-->
      <script type="text/javascript" src="vendor/slick/slick.min.js"></script>
      <!-- Sidebar JS-->
      <script type="text/javascript" src="vendor/sidebar/hc-offcanvas-nav.js"></script>
      <!-- Custom scripts for all pages-->
      <script src="js/osahan.js"></script>
   </body>
</html>