<?php
session_start();
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: /dbgenvoc/");
    exit;
}

require_once __DIR__ . "/../../src/db.php";
require_once __DIR__ . "/../../src/csrf.php";
$user_db = db_users();
// Define variables and initialize with empty values
$captcha = $username = $password = "";
$captcha_err = $username_err = $password_err = $invalid_err = "";

// Processing form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!csrf_verify()) {
        http_response_code(403);
        die("Invalid CSRF token. Please refresh the page and try again.");
    }

    $captcha = $_SESSION['code'] ?? '';
    unset($_SESSION['code']); // single-use CAPTCHA
    // Check if username is empty
    if (empty(trim($_POST["username"] ?? ''))) {
        $username_err = "Please enter username.";
    } else {
        $username = trim($_POST["username"]);
    }

    // Check if password is empty
    if (empty(trim($_POST["password"] ?? ''))) {
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }

    // Validate credentials
    if (empty($username_err) && empty($password_err)) {
        if ($captcha !== '' && hash_equals((string)$captcha, trim($_POST["captcha"] ?? ''))) {

            // Prepare a select statement
            $sql = "SELECT id, username, password FROM users_request WHERE username = ?" . DB_CI . " AND active='1'";

            $stmt = $user_db->prepare($sql);
            $stmt->execute([$username]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $id = $row['id'];
                $stored_password = (string)$row['password'];
                $pw_info = password_get_info($stored_password);
                $is_valid = false;
                $needs_rehash = false;

                if (!empty($pw_info['algo'])) {
                    $is_valid = password_verify($password, $stored_password);
                    $needs_rehash = $is_valid && password_needs_rehash($stored_password, PASSWORD_DEFAULT);
                } else {
                    // Legacy plaintext password: verify with constant-time compare and transparently upgrade to password_hash.
                    $is_valid = hash_equals($stored_password, $password);
                    $needs_rehash = $is_valid;
                }

                if ($is_valid) {
                    if ($needs_rehash) {
                        $upd = $user_db->prepare("UPDATE users_request SET password = ? WHERE id = ?");
                        $upd->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                    }
                    // Prevent session fixation
                    session_regenerate_id(true);
                    $_SESSION["loggedin"] = true;
                    $_SESSION["id"] = $id;
                    $_SESSION["username"] = $row['username'];

                    // Redirect user to welcome page
                    header("location: /dbgenvoc/");
                    exit;
                } else {
                    $password_err = "";
                    $invalid_err = "Invalid credentials";
                }
            } else {
                $username_err = "";
                $invalid_err = "Invalid credentials";
            }

        //for captcha
        } else {
            $captcha_err = "Please enter valid captcha";
        }
    }
}
//echo "$_POST['captcha']";
//require_once "captcha_chk.php";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>dbGENVOC Login</title>
    <link rel="stylesheet" href="/dbgenvoc/assets/css/vendor/bootstrap.min.css">
    <script src="/dbgenvoc/assets/js/vendor/jquery.min.js"></script>
    <script src="/dbgenvoc/assets/js/vendor/popper.min.js"></script>
    <script src="/dbgenvoc/assets/js/vendor/bootstrap.min.js"></script>
    <script async defer data-website-id="7f9bae7a-c618-4f0f-8005-d349a56e8fed"
        src="https://research.nibmg.ac.in/umami/script.js"></script>

</head>

<body>

    <nav class="navbar navbar-expand navbar-light fixed-top" style="height:68px; background-color: #5DADE2;">
        <!--<a class="navbar-brand font-weight-bold" href="/dbgenvoc/" >
 <img src="/dbgenvoc/assets/img/dbgenvoc.png" alt="logo" style="width:150px;">
Oral Cancer Variants Database
</a>-->
        <a class="navbar-brand font-weight-bold" href="/dbgenvoc/">
            <img src="/dbgenvoc/assets/img/dbgenvoc.png" alt="logo" style="width:500px;">
        </a>

        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#collapsibleNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="collapsibleNavbar">

            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" href="/dbgenvoc/">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" href="/dbgenvoc/help.php">Help</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" href="/dbgenvoc/contact.php">Contact Us</a>
                </li>
                <li class="nav-item">
                    <?php
                    if (!empty($_SESSION["loggedin"])) {
                        ?>
                        <a class="nav-link font-weight-bold"
                            href="/dbgenvoc/auth/logout.php"><b><?php echo htmlspecialchars($_SESSION["username"]); ?></b> log
                            out</a>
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

    <!-- <link rel="stylesheet" type="text/css" href="../dbgenvoc/css/login/bootstrap.css" />-->

    <style type="text/css">
        body {
            font: 14px sans-serif;
        }

        .wrapper {
            width: 500px;
            padding: 20px;
        }
    </style>

    <div class="container wrapper">
        <button onclick="history.go(-1);">Return to previous page</button>
        <h3>Want to access dbGENVOC germline data? </h3>
        <!--<h2>Login</h2>-->
        <h4>Please fill in your credentials to login.</h4>
        <p>(<font color="red">CARE: </font>Username and password are case sensitive.)</p>
        <!--<form action="<?php //echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">-->
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        <?php echo csrf_field(); ?>
            <div class="form-group <?php echo (!empty($username_err)) ? 'has-error' : ''; ?>">
                <label>Username<font color="red">*</font></label>
                <input type="text" autocomplete="off" name="username" class="form-control"
                    value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>">
                <span class="help-block"><?php echo $username_err; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($password_err)) ? 'has-error' : ''; ?>">
                <label>Password<font color="red">*</font></label>
                <input type="password" name="password" class="form-control">
                <span class="help-block"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($invalid_err)) ? 'has-error' : ''; ?>">
                <span class="help-block"><?php echo $invalid_err; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($captcha_err)) ? 'has-error' : ''; ?>">
                <label>Enter the text as shown below<font color="red">*</font></label>
                <br><img src="/dbgenvoc/auth/captcha.php" /> <br> <input type="text" autocomplete="off" name="captcha"
                    class="form-control">
                <!--      <br><img src="captcha-test.php" /> <input type="text" autocomplete="off" name="captcha" class="form-control"> -->
                <span class="help-block" style="color:red; font-weight:bold"><?php echo $captcha_err; ?></span>
            </div>

            <!-- <p> <?php //echo "<mark>".$_SESSION['code']."</mark>"; ?> </p>
<p><table class="table-bordered" ><tr><th style="border: 0.1px solid #ccc">
 <?php // echo "<mark><font size='4'> ".$_SESSION['code']."</font></mark>"; ?>
</th></tr></table><br></p>
-->

            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Login">
            </div>
            <p>Forgot password? <a href="/dbgenvoc/auth/reset-password.php">Click here to reset your password</a>.</p>
            <p>Don't have an account? <a href="/dbgenvoc/auth/register.php">Sign up now</a>.</p>
        </form>
    </div>
</body>

</html>
