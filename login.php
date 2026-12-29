<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/dbconnection.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = filter_var(post_string('email', 254), FILTER_VALIDATE_EMAIL);
    $password = (string)($_POST['password'] ?? '');

    if (!$email || $password === '') {
        $error = 'Please enter a valid email and password.';
    } else {
        $stmt = $con->prepare('SELECT id, name, email, password FROM user WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && verify_and_upgrade_password($con, 'user', (int)$user['id'], $password, (string)$user['password'])) {
            session_regenerate_id(true);
            $_SESSION['login'] = $user['email'];
            $_SESSION['id'] = (int)$user['id'];
            $_SESSION['name'] = $user['name'];
            redirect_to('dashboard.php');
        }
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Clentivo | Sign in</title>
<link href="assets/plugins/boostrapv3/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet"><link href="assets/css/responsive.css" rel="stylesheet">
</head>
<body class="error-body no-top">
<div class="container"><div class="row login-container column-seperation">
<div class="col-md-5 col-md-offset-1"><h2>Sign in to Clentivo</h2><p><a href="registration.php">Create an account</a></p></div>
<div class="col-md-5"><br>
<?php if ($error !== ''): ?><p class="text-danger" role="alert"><?= e($error) ?></p><?php endif; ?>
<form class="login-form" method="post" action="">
<div class="form-group"><label for="email">Email</label><input type="email" name="email" id="email" class="form-control" required maxlength="254" autocomplete="username"></div>
<div class="form-group"><label for="password">Password</label><input type="password" name="password" id="password" class="form-control" required autocomplete="current-password"></div>
<button class="btn btn-primary btn-cons pull-right" name="login" type="submit">Sign in</button>
<p><a href="forgot-password.php">Forgot password?</a></p>
</form></div></div></div>
<script src="assets/plugins/jquery-1.8.3.min.js"></script><script src="assets/plugins/bootstrap/js/bootstrap.min.js"></script>
</body></html>
