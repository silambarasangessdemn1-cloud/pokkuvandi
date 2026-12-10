<?php 
include('config/setup.php'); 

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Clear client-side role storage and redirect to home page
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="refresh" content="0;url=Directory.php">
    <script>
        try {
            localStorage.removeItem('user_type');
            sessionStorage.removeItem('show_driver_popup_now');
            sessionStorage.removeItem('app_vehicle_msg_shown');
        } catch (e) {}
        window.location.replace('Directory.php');
    </script>
</head>
<body></body>
</html>
<?php
exit();



 



?>















 

 