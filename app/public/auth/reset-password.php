<?php
session_start();


// Include config file
require_once __DIR__ . "/../../src/db.php";
require_once __DIR__ . "/../../src/csrf.php";
$user_db = db_users();

// Define variables and initialize with empty values
$current_password = $new_password = $confirm_password = "";
$current_password_err = $new_password_err = $confirm_password_err = "";
$is_logged_in = !empty($_SESSION["loggedin"]) && !empty($_SESSION["username"]);

// Processing form data when form is submitted (authenticated users only)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_verify()) {
        http_response_code(403);
        die("Invalid CSRF token. Please refresh the page and try again.");
    }
    if (!$is_logged_in) {
        header("location: /dbgenvoc/auth/login.php");
        exit();
    }

    $username = $_SESSION["username"];

    // Validate current password
    if (empty(trim($_POST["current_password"] ?? ''))) {
        $current_password_err = "Please enter your current password.";
    } else {
        $current_password = trim($_POST["current_password"]);
    }

    // Validate new password
    if (empty(trim($_POST["new_password"] ?? ''))) {
        $new_password_err = "Please enter the new password.";
    } elseif (strlen(trim($_POST["new_password"])) < 8) {
        $new_password_err = "Password must have at least 8 characters.";
    } else {
        $new_password = trim($_POST["new_password"]);
    }

    // Validate confirm password
    if (empty(trim($_POST["confirm_password"] ?? ''))) {
        $confirm_password_err = "Please confirm the password.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($new_password_err) && ($new_password !== $confirm_password)) {
            $confirm_password_err = "Password did not match.";
        }
    }

    // Check input errors before updating the database
    if (empty($current_password_err) && empty($new_password_err) && empty($confirm_password_err)) {
        $sql = "SELECT id, username, password FROM users_request WHERE username = ?" . DB_CI . " AND active='1'";
        $stmt = $user_db->prepare($sql);
        $stmt->execute([$username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $stored_password = (string)$row['password'];
            $pw_info = password_get_info($stored_password);
            $valid_current = !empty($pw_info['algo'])
                ? password_verify($current_password, $stored_password)
                : hash_equals($stored_password, $current_password);

            if ($valid_current) {
                $hashed_new = password_hash($new_password, PASSWORD_DEFAULT);
                $upd = $user_db->prepare("UPDATE users_request SET password = ? WHERE id = ?");
                $upd->execute([$hashed_new, $row['id']]);

                // Password updated successfully. Destroy the session and redirect to login page.
                session_destroy();
                header("location: /dbgenvoc/auth/login.php");
                exit();
            } else {
                $current_password_err = "Current password is incorrect.";
            }
        } else {
            $current_password_err = "Account not found or inactive.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
    <!-- <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.css">
    <style type="text/css">
        body{ font: 14px sans-serif; }
        .wrapper{ width: 350px; padding: 20px; }
    </style> -->

<script async defer data-website-id="7f9bae7a-c618-4f0f-8005-d349a56e8fed" src="https://research.nibmg.ac.in/umami/umami.js"></script>
</head>
<body>
<meta name="viewport" content="width=device-width, initial-scale=1">
        <!-- Latest compiled and minified CSS -->
        <link rel="stylesheet" href="/dbgenvoc/assets/css/vendor/bootstrap.min.css">
        <script src="/dbgenvoc/assets/js/vendor/jquery.min.js"></script>
        <script src="/dbgenvoc/assets/js/vendor/popper.min.js"></script>
        <script src="/dbgenvoc/assets/js/vendor/bootstrap.min.js"></script>

<nav class="navbar navbar-expand navbar-light fixed-top " style="height:68px; background-color:#5DADE2;" >
<!--<a class="navbar-brand font-weight-bold" href="/dbgenvoc/" >
 <img src="/dbgenvoc/assets/img/dbgenvoc.png" alt="logo" style="width:150px;">
Oral Cancer Variants Database
</a>-->
<a class="navbar-brand font-weight-bold" href="/dbgenvoc/" >
 <img src="/dbgenvoc/assets/img/dbgenvoc.png" alt="logo" style="width:500px;">
</a>
<div class="collapse navbar-collapse justify-content-end" id="collapsibleNavbar">
<ul class="navbar-nav">
<li class="nav-item">
<a class="nav-link font-weight-bold" href="/dbgenvoc/">Home</a>
</li>
<li class="nav-item">
<a class="nav-link font-weight-bold" href="/dbgenvoc/help.php">Help</a>
</li>
<li class="nav-item">
<a class="nav-link font-weight-bold" href="/dbgenvoc/contact.php">Contact</a>
</li>
</ul>
<ul class="navbar-nav">
<li class="nav-item">
<?php
if(!empty($_SESSION["loggedin"])){
?>
<a class="nav-link font-weight-bold" href="/dbgenvoc/auth/logout.php"><b><?php echo htmlspecialchars($_SESSION["username"]); ?></b> log out</a>
<?php
}
?>
</li>
</ul>
</div>
<a class="navbar-brand" href="https://www.nibmg.ac.in" target="_blank">
 <img src="/dbgenvoc/assets/img/nibmg.png" alt="logo" style="width:100px;">
</a>

</nav><br><br>
<br><br><br>


<!--<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.css">-->

    <style type="text/css">
        body{ font: 14px sans-serif; }
        .wrapper{ width: 350px; padding: 20px; }
    </style>
    <div class="container wrapper">
        <h2>Change Password</h2>
        <?php if (!$is_logged_in): ?>
            <p>You must be <a href="/dbgenvoc/auth/login.php">logged in</a> to change your password.</p>
            <p>If you have forgotten your password, please contact the dbGENVOC Data Access Committee at <a href="mailto:dbgenvoc-daco@nibmg.ac.in">dbgenvoc-daco@nibmg.ac.in</a>.</p>
        <?php else: ?>
        <p>Please fill out this form to change your password for <b><?php echo htmlspecialchars($_SESSION["username"], ENT_QUOTES, 'UTF-8'); ?></b>.</p>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"], ENT_QUOTES, 'UTF-8'); ?>" method="post">
        <?php echo csrf_field(); ?>
            <div class="form-group <?php echo (!empty($current_password_err)) ? 'has-error' : ''; ?>">
                <label>Current Password</label>
                <input type="password" name="current_password" class="form-control">
                <span class="help-block" style="color:red;"><?php echo htmlspecialchars($current_password_err, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>

            <div class="form-group <?php echo (!empty($new_password_err)) ? 'has-error' : ''; ?>">
                <label>New Password (min 8 characters)</label>
                <input type="password" name="new_password" class="form-control">
                <span class="help-block" style="color:red;"><?php echo htmlspecialchars($new_password_err, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="form-group <?php echo (!empty($confirm_password_err)) ? 'has-error' : ''; ?>">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control">
                <span class="help-block" style="color:red;"><?php echo htmlspecialchars($confirm_password_err, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Submit">
            </div>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>
