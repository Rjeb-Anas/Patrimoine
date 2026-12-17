<?php
session_start();
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    unset($params['lifetime']);
    $params['expires'] = time() - 3600;
    setcookie(session_name(), '', $params);
}

session_destroy();
header("Location: login.php");
exit;
?>
