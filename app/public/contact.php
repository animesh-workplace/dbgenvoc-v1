<?php
session_start();
require_once __DIR__ . "/../src/db.php";
require_once __DIR__ . "/../src/csrf.php";
$user_db = db_users();

$captcha=$feedback=$name = $email= "";
$captcha_err=$feedbackErr=$nameErr = $emailErr = "";

if($_SERVER["REQUEST_METHOD"] == "POST")
{
        if (!csrf_verify()) {
                http_response_code(403);
                die("Invalid CSRF token. Please refresh the page and try again.");
        }
        $captcha = $_SESSION['code'] ?? '';
        unset($_SESSION['code']); // single-use CAPTCHA
        if (empty($_POST["name"])) {
                $nameErr = "Name is required";
        } else {
                $name = test_input($_POST["name"]);
                if (!preg_match("/^[a-zA-Z ]*$/",$name)) {
                        $nameErr = "Only letters and white space allowed";
                }
                else{$nameErr="";}
        }

        if (empty($_POST["email"])) {
                $emailErr = "Email is required";
        } else {
                $email = test_input($_POST["email"]);
                // check if e-mail address is well-formed
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $emailErr = "Invalid email format";
                }
                else{$emailErr="";}
        }
    if (empty($_POST["feedback"])) {
                $feedbackErr = "Please enter text";
        }
        else
        {
                $feedback = test_input($_POST["feedback"]);
                $feedbackErr="";
        }

 if($captcha !== '' && hash_equals((string)$captcha, trim($_POST["captcha"] ?? '')))
 {
    if(empty($nameErr) && empty($emailErr) && empty($feedbackErr))
    {
            // Server-side submission caps (shared with registration): each
            // feedback insert triggers an email to the DAC committee.
            require_once __DIR__ . '/../src/ratelimit.php';
            dbgenvoc_flood_migrate($user_db);
            if (!dbgenvoc_flood_allowed($user_db, $email, dbgenvoc_client_ip())) {
                $feedbackErr = "Too many requests from this email or address. Please try again later or contact us directly.";
            } else {
            $stmt = $user_db->prepare("INSERT INTO feedback (name,email,feedback,ip) VALUES (?,?,?,?)");
                $stmt->execute([$name,$email,$feedback,dbgenvoc_client_ip()]);
                $email = $_POST['email'];

                // Notify the DAC committee over Gmail SMTP (was: PHP mail()).
                require_once __DIR__ . '/../src/mailer.php';
                $message = '
                        ------------------------<br>
                        Name: ' . htmlspecialchars($name) . '<br>
                        Email: ' . htmlspecialchars($email) . '<br>
                        Feedback: ' . htmlspecialchars($feedback) . '<br>
                        ------------------------
                        ';
                // Flush the redirect to the browser immediately so slow/blocked
                // outbound SMTP never leaves the user hanging on form submit.
                header("location: /dbgenvoc/contact.php?sent=1");
                if (function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                }
                send_dac_email('dbGENVOC feedback', $message, $email);
                exit;
            }
        } else{
                        echo "Something went wrong. Please try again later.";
                }
        }
        else
        {
                $captcha_err= "Please enter valid captcha";
        }

        db_close($user_db);
}


function test_input($data) {
  $data = trim($data);
  $data = stripslashes($data);
  return $data;
}

?>

<html lang="en">
<head>
<?php
$page_title = 'Contact | dbGENVOC - Database of Genomic Variants of Oral Cancer';
$page_description = 'Contact the dbGENVOC team at BRIC-NIBMG or submit feedback about the oral cancer genomic variants database.';
$page_canonical = 'https://research.nibmg.ac.in/dbgenvoc/contact.php';
require __DIR__ . '/../src/partials/seo-head.php';
?>
  <link rel="stylesheet" href="/dbgenvoc/assets/css/vendor/bootstrap.min.css">
 <script src="/dbgenvoc/assets/js/vendor/jquery.min.js"></script>
 <script src="/dbgenvoc/assets/js/vendor/popper.min.js"></script>
<script src="/dbgenvoc/assets/js/vendor/bootstrap.min.js"></script>
</head>

<body>
<nav class="navbar navbar-expand navbar-light fixed-top" style="height:68px; background-color: #5DADE2;" >
<!--<a class="navbar-brand font-weight-bold" href="/dbgenvoc/" >
 <img src="/dbgenvoc/assets/img/dbgenvoc.png" alt="logo" style="width:150px;">
Oral Cancer Variants Database
</a>-->
<a class="navbar-brand font-weight-bold" href="/dbgenvoc/" >
 <img src="/dbgenvoc/assets/img/dbgenvoc.png" alt="dbGENVOC logo" style="width:500px;">
</a>
<!--<h4><b>Oral Cancer Variants Database</b></h4>-->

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
 <img src="/dbgenvoc/assets/img/nibmg.png" alt="NIBMG logo" style="width:100px;">
</a>

</nav>

<br><br><br><br><br>


<!--<link rel="stylesheet" type="text/css" href="../dbgenvoc/css/login/bootstrap.css" />
-->	<style type="text/css">
        body{ font: 14px sans-serif; }
        .wrapper{ width: 500px; padding: 20px; }
        </style>

<div class="container wrapper">
<h1 class="h3">Contact Details</h1>
</div>
<div class="container wrapper">
<div class="row">
<div class="col">
<p style="color:black">Address:</p>
<p style="color:black">NATIONAL INSTITUTE OF BIOMEDICAL GENOMICS</p>

<p style="color:black">P.O.: N.S.S., Kalyani 741251, West Bengal, INDIA<p>
<br>
<p style="color:black">Maintained By:</p>
<p style="color:blue;">aks1@nibmg.ac.in</p>
<br>
<p style="color:black">Correspondence:</p>
<p style="color:blue;">nkb1@nibmg.ac.in</p>
</div>
</div>
</div>
<!--Feedback section-->
<hr>
<div class="container wrapper">
<h2 class="h4">Feedback for dbGENVOC</h2>
<?php if (isset($_GET['sent']) && $_GET['sent'] === '1'): ?>
<div class="alert alert-success" role="alert">Thank you! Your feedback has been submitted.</div>
<?php endif; ?>
</div>

<div class="container wrapper">
<form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
<?php echo csrf_field(); ?>
    <div class="form-group <?php echo (!empty($nameErr)) ? 'has-error' : ''; ?>">
            <label>Name</label>
            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="help-block"><?php echo $nameErr; ?></span>
        </div>
        <div class="form-group <?php echo (!empty($emailErr)) ? 'has-error' : ''; ?>">
            <label>E-mail</label>
            <input type="text" name="email" class="form-control" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="help-block"><?php echo $emailErr; ?></span>
        </div>
    <div class="form-group <?php echo (!empty($feedbackErr)) ? 'has-error' : ''; ?>">
            <label>Please provide your suggestions to improve dbGENVOC</label>
            <textarea name="feedback" class="form-control" rows="9" cols="200" wrap="hard"><?php echo htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8'); ?></textarea>
            <span class="help-block" style="color:red;"><?php echo htmlspecialchars($feedbackErr, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
     <div class="form-group <?php echo (!empty($captcha_err)) ? 'has-error' : ''; ?>">
            <label>Enter the text as shown below<font color="red">*</font></label>
            <!--img src="captcha-test.php" /> <input type="text" name="captcha" class="form-control">-->
            <img src="/dbgenvoc/auth/captcha.php" alt="CAPTCHA verification code" /> <input type="text" name="captcha" class="form-control">
            <span class="help-block" style="color:red;font-weight:bold"><?php echo $captcha_err; ?></span>
            </div>
        <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Submit">
        </div>
</form>
   </div>


</body>
</html>
