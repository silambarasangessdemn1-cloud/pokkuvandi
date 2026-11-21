<?php include('config/setup.php')?>
<?php session_start();?>

<?php

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if(isset($_POST['login_submit']))
{
    $input_email = trim($_POST['lee_mobile_number']);
    $safe_email = mysqli_real_escape_string($config, $input_email);
 
    $result22 = mysqli_query($config, "SELECT * FROM customer_master WHERE Customer_Mail_id='$safe_email' LIMIT 1");	
    $user = mysqli_fetch_array($result22);

    if($user){
        $logg = $user["Customer_Active_Status"];
        if($logg == 1)
        {
            $sendmail = $user["Customer_Mail_id"];
            $customerId = $user["Customer_Id"];

            // Rate-limiting check: allow 1 email per 60 seconds per customer
            $last_token_time = !empty($user['reset_token_created_at']) ? strtotime($user['reset_token_created_at']) : 0;
            if ($last_token_time && (time() - $last_token_time) < 60) {
                $seconds_left = 60 - (time() - $last_token_time);
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['status' => 'error', 'message' => "Please wait {$seconds_left} seconds before requesting another reset email."]);
                    exit;
                } else {
                    echo "<script>alert('Please wait {$seconds_left} seconds before requesting another reset email.'); window.location.href='signin.php';</script>";
                    exit;
                }
            }

            // Generate secure random reset token
            $reset_token = bin2hex(random_bytes(32));
            $now_dt = date('Y-m-d H:i:s');
            mysqli_query($config, "UPDATE customer_master SET reset_token='$reset_token', reset_token_created_at='$now_dt' WHERE Customer_Id='$customerId'");

            $admin_mail = mysqli_query($config, "SELECT Email_id, website FROM lee_master LIMIT 1");	
            $adminma = mysqli_fetch_array($admin_mail);
            $website_name = !empty($adminma['website']) ? $adminma['website'] : 'Pokkuvandi';

            $server_host = !empty($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : (!empty($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'pokkuvandi.com');
            $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
            $reset_link = $scheme . '://' . $server_host . '/App/forget_change_password.php?token=' . $reset_token;

            include('email/simple.php');
                                 
            $mail = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Password Reset Request</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f6f8; margin: 0; padding: 20px; }
        .container { max-width: 560px; margin: 0 auto; padding: 30px 25px; background-color: #ffffff; border: 1px solid #e1e4e8; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
        h2 { color: #199b37; margin-top: 0; font-size: 22px; text-align: center; }
        p { color: #495057; font-size: 15px; line-height: 1.6; }
        .btn-reset { display: block; width: 220px; margin: 25px auto; padding: 12px 20px; background-color: #199b37; color: #ffffff !important; text-align: center; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 15px; }
        .note { font-size: 13px; color: #6c757d; border-top: 1px solid #e9ecef; padding-top: 15px; margin-top: 25px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Pokkuvandi Password Reset Request</h2>
        <p>Hello,</p>
        <p>We received a request to reset your Pokkuvandi account password. Click the button below to set a new password:</p>
        <p><a href="'.$reset_link.'" class="btn-reset" target="_blank">Reset Password</a></p>
        <p style="word-break: break-all; font-size: 13px; color: #6c757d;">Or copy and paste this link in your browser:<br><a href="'.$reset_link.'">'.$reset_link.'</a></p>
        <div class="note">
            <p style="margin: 0;">This reset link will expire in <strong>24 hours</strong>. If you did not request a password change, please ignore this email or contact support.</p>
        </div>
    </div>
</body>
</html>';

            $mail_sent = smtp_mailer($sendmail, 'Pokkuvandi Password Change Request', $mail, $mail_err);

            if ($mail_sent) {
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['status' => 'success', 'message' => "Password reset email sent successfully to {$sendmail}"]);
                    exit;
                } else {
                    echo "<script>alert('Check your email. A password reset link has been sent to your email ID successfully.'); window.location.href='signin.php';</script>";
                    exit;
                }
            } else {
                error_log("Failed to send forget password email to " . $sendmail . ": " . $mail_err);
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['status' => 'error', 'message' => 'Failed to send email. Error: ' . $mail_err]);
                    exit;
                } else {
                    echo "<script>alert('Failed to send email. Please contact administrator or check server mail settings.');</script>";
                }
            }
        } else {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Your Profile is Locked by Admin. Please contact support.']);
                exit;
            } else {
                echo "<script>alert('Your Profile is Locked by Admin. Please contact support.');</script>";
            }
        }
    } else {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Email ID is not registered in our system.']);
            exit;
        } else {
            echo "<script>alert('Email Not Valid');</script>";
        }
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
   <body class="fixed-bottom-padding">
      <div class="theme-switch-wrapper">
         <label class="theme-switch" for="checkbox">
            <input type="checkbox" id="checkbox" />
            <div class="slider round"></div>
            <i class="icofont-moon"></i>
         </label>
         <em>Enable Dark Mode!</em>
      </div>
      <!-- sign in -->
      <div class="osahan-signin">
         <div class="border-bottom p-3 d-flex align-items-center" style="background-color:#68ba61;">
        <center> <img class="index-osahan-logo" src="
            <?php 
            
            $inro_logo=mysqli_query($config,"select Logo_Path,logo_status from lee_master");
            while($logo=mysqli_fetch_array($inro_logo))
            {
                 $logstatus=$logo[1];
if($logstatus == 1)
{
    $ms=substr($logo[0],6);
				  echo  $ms;
}else{
    echo "../photos/logo/no_logo.png";

}

            }
            
            ?>
            
            
            
            
            
            " alt="leefoodies Logo" style="
    height: 51px;
"></center>
         <h4> <?php 
            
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
            
            ?>   </h4>
        
             


         </div>
		 
	 
 
		 
         <div class="p-3">
            <h2 class="my-0">Forget Password</h2>
            </br>
       

		   <form action="forgetpassword.php" method="post">
               <div class="form-group">
                  <label for="exampleInputEmail1">Email</label>
                  <input placeholder="Enter Your Register Email" type="email" required class="form-control" name="lee_mobile_number" id="exampleInputEmail1" >
               </div> 
			  
            
            <button type="submit" class="btn btn-success btn-lg rounded btn-block" name="login_submit">Send To Mail</button>
            </form>
          



		  
         </div>
      </div>
      <!-- footer fixed -->
    
    
   <?php include('promo_footermenu.php');?>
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