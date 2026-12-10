<?php
include('config/setup.php');

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
if ($email === '') {
    echo "0";
    exit;
}

$safe_email = mysqli_real_escape_string($config, $email);
$exclude_id = isset($_POST['exclude_id']) ? (int)$_POST['exclude_id'] : 0;

$sql = "SELECT Customer_Id FROM customer_master WHERE LOWER(TRIM(Customer_Mail_id)) = LOWER('$safe_email')";
if ($exclude_id > 0) {
    $sql .= " AND Customer_Id != '$exclude_id'";
}
$sql .= " LIMIT 1";

$res = mysqli_query($config, $sql);
if ($res && mysqli_num_rows($res) > 0) {
    echo "1";
} else {
    echo "0";
}
?>
