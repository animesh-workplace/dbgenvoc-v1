<?php
session_start();
require_once __DIR__ . "/../../src/db.php";
require_once __DIR__ . "/../../src/csrf.php";
$user_db = db_users();

$captcha=$research=$name = $email =$designation = $affiliation = $phone = $username = $password = $confirm_password = "";
$captcha_err=$researchErr=$nameErr = $emailErr = $designationErr = $affiliationErr = $phoneErr =  $username_err = $password_err = $confirm_password_err = "";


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
            // check if name only contains letters and whitespace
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

    if (empty($_POST["designation"])) {
            $designationErr = "Designation is required";
      } else {
            $designation = test_input($_POST["designation"]);
            if (!preg_match("/^[a-zA-Z ]*$/",$designation)) {
                  $designationErr = "Only letters and white space allowed";
            }
            else{$designationErr="";}
      }

    if (empty($_POST["affiliation"])) {
            $affiliationErr = "Affiliation is required";
      } else {
            $affiliation = test_input($_POST["affiliation"]);
            if (!preg_match("/^[a-zA-Z ]*$/",$affiliation)) {
                 $affiliationErr = "Only letters and white space allowed";
            }
            else{$affiliationErr="";}
      }

    if (empty($_POST["phone"])) {
            $phoneErr = "Phone number is required";
      } else {
            $phone = test_input($_POST["phone"]);
            if (!preg_match("/^[0-9]{10}$/",$phone)) {
                $phoneErr = "Please enter 10 digit numbers";
            }
            else{$phoneErr="";}
      }

    if (empty($_POST["research"])) {
        $researchErr = "Research details is required";
      }
    else
    {
            $research = test_input($_POST["research"]);
            $researchErr="";
      }


    if(empty(trim($_POST["username"])))
    {
            $username_err = "Please enter a username.";
        }
    else{
            // Check whether the username is already taken (parameterized).
            $stmt = $user_db->prepare("SELECT id FROM users_request WHERE username = ?" . DB_CI);
            $stmt->execute([trim($_POST["username"])]);
            if($stmt->fetch()){
                $username_err = "This username is already taken.";
            } else{
                $username = trim($_POST["username"]);
            }
        }



    if($captcha !== '' && hash_equals((string)$captcha, trim($_POST["captcha"] ?? '')))
    {
        if(empty($nameErr) && empty($emailErr) && empty($designationErr) && empty($affiliationErr) && empty($phoneErr) && empty($researchErr) && empty($username_err) && empty($password_err) && empty($confirm_password_err)){
            // Server-side submission caps: each registration sends email, so a
            // bot that passed the PoW once must not be able to mail-bomb the
            // DAC inbox or arbitrary applicant addresses.
            require_once __DIR__ . "/../../src/ratelimit.php";
            dbgenvoc_flood_migrate($user_db);
            if (!dbgenvoc_flood_allowed($user_db, $email, dbgenvoc_client_ip())) {
                $emailErr = "Too many requests from this email or address. Please try again later or contact us directly.";
            }
        }

    if(empty($nameErr) && empty($emailErr) && empty($designationErr) && empty($affiliationErr) && empty($phoneErr) && empty($researchErr) && empty($username_err) && empty($password_err) && empty($confirm_password_err)){

            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $hash = bin2hex(random_bytes(16));
            $raw_password = bin2hex(random_bytes(8));
            $password_hashed = password_hash($raw_password, PASSWORD_DEFAULT);

            // Store the registration request (parameterized, hashed password).
            $stmt = $user_db->prepare("INSERT INTO users_request (name,email,designation,affiliation,phone_number,research,username, password,hash,ip) VALUES (?,?,?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name,$email,$designation,$affiliation,$phone, $research,$username, $password_hashed,$hash,dbgenvoc_client_ip()]);

            // Notify the DAC committee over Gmail SMTP (was: shell_exec python mail scripts).
            require_once __DIR__ . '/../../src/mailer.php';
            $dac_body = '
                <p>A new dbGENVOC germline data access request has been submitted.</p>
                <p>
                ------------------------<br>
                Name: ' . htmlspecialchars($name) . '<br>
                Email: ' . htmlspecialchars($email) . '<br>
                Designation: ' . htmlspecialchars($designation) . '<br>
                Affiliation: ' . htmlspecialchars($affiliation) . '<br>
                Phone: ' . htmlspecialchars($phone) . '<br>
                Research Details: ' . htmlspecialchars($research) . '<br>
                ------------------------
                </p>
                <p style="color:#888">This is an auto generated email.</p>';
            // Flush the redirect to the browser immediately so slow/blocked
            // outbound SMTP never leaves the applicant hanging on submit.
            header("location: /dbgenvoc/auth/register-success.php");
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }

            send_dac_email('dbGENVOC data access request - ' . $name, $dac_body, $email);

            // Acknowledge the applicant.
            send_applicant_confirmation($email, $name);
            exit;

            //shell_exec("python3 /home/sanchari/only_mail_service/send_mail_daco.py --message '{\"username\": \"L_$name\", \"email\": \"$email\", \"designation\": \"$designation\", \"affiliation\": \"$affiliation\", \"phone\": \"$phone\", \"research\": \"$research\"}'");

/*
            $to      = $email;
            $subject = 'dbGENVOC germline data request';
            $msg = 'We appreciate your interest in dbGENVOC germline data. The dbGENVOC Data Access Committee (DACO) will review the research proposal and determine whether access can be provided. The procedure of determination normally is about five working days, after submission of the registration form.  We will contact you with login credentials through email after successful fulfillment of all the requirements. Thank you.';

        //	$to1      = 'portal.nibmg@gmail.com' ;
        //	$to2      = 'sanchari06@gmail.com' ;
            //$to2      = 'nkb1@nibmg.ac.in' ;
            //$subject1 = 'dbGENVOC germline data request';

        /*	$details= '

            This is an auto generated email.

            Name: '.$name.'

                        Email: '.$email.'

                        Designation: '.$designation.'

                        Affiliation: '.$affiliation.'

                        Phone: '.$phone.'

                        Research Details: '.$research.'

';

                        //Email: '.$email.'
            //mail($to, $subject, $msg);
            //mail($to1, $subject1, $details);
            //mail($to2, $subject1, $details);

 use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require '../contact-mail/vendor/autoload.php';

$mail = new PHPMailer(true);
$mail->From = "portal.nibmg@gmail.com";
$mail->FromName = "dbGENVOC contact";
$mail->addAddress($to);
$mail->addReplyTo("portal.nibmg@gmail.com", "Reply");
$mail->addBCC("sp3@nibmg.ac.in");
//$mail->addBCC("nkb1@nibmg.ac.in");
$mail->isHTML(true);
$mail->Subject = $subject;
$mail->Body = $details;
//$mail->Body = $msg;
$mail->AltBody = "This is the plain text version of the email content";

try {
    $mail->send();
        //echo "Message has been sent successfully";
        } catch (Exception $e) {
            echo "Mailer Error: " . $mail->ErrorInfo;
        }

 */


        //$message='dbGENVOC germline data request from '.$email.'';
            /*$message = '

            Thanks for signing up!
            Your account has been created, you can login with the following credentials after you have activated your account by pressing the url below.

            ------------------------
            Username: '.$username.'
            Password: '.$password.'
            ------------------------

            Please click this link to activate your account:
            //http://10.10.4.214/test/dbgenvoc/verify.php?email='.$email.'&hash='.$hash.'
            https://research.nibmg.ac.in/dbgenvoc/auth/verify.php?email='.$email.'&hash='.$hash.'

';*/

            //$headers = 'From: nibmg portal' . "\r\n"; // Set from headers
            //$headers .= "Reply-To: The Sender <portal.nibmg@gmail.com>\r\n";
            //mail($to1, $subject2, $details, $headers);
            //mail($to1, $subject2, $msg, $headers);
        //	mail("sanchari06@gmail.com", "Message", "A simple message.", $headers);

                 header("location: /dbgenvoc/auth/register-success.php");
                 exit;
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

<!DOCTYPE html>
<html lang="en">
<head>
<?php
$page_title = 'Sign Up | dbGENVOC - Database of Genomic Variants of Oral Cancer';
$page_robots = 'noindex, nofollow';
require __DIR__ . '/../../src/partials/seo-head.php';
?>
        <link rel="stylesheet" href="/dbgenvoc/assets/css/vendor/bootstrap.min.css">
        <script src="/dbgenvoc/assets/js/vendor/jquery.min.js"></script>
        <script src="/dbgenvoc/assets/js/vendor/popper.min.js"></script>
    <script src="/dbgenvoc/assets/js/vendor/bootstrap.min.js"></script>

</head>
<body>

    <nav class="navbar navbar-expand navbar-light fixed-top" style="height:68px; background-color: #5DADE2;">
<!--	<a class="navbar-brand font-weight-bold" href="/dbgenvoc/" >
    <img src="/dbgenvoc/assets/img/dbgenvoc.png" alt="logo" style="width:150px;">
    Oral Cancer Variants Database
    </a>-->
    <a class="navbar-brand font-weight-bold" href="/dbgenvoc/" >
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

    <!--<link rel="stylesheet" type="text/css" href="../dbgenvoc/css/login/bootstrap.css" />-->

    <style type="text/css">
        body{ font: 14px sans-serif; }
        .wrapper{ width: 400px; padding: 20px; }
    </style>


    <div class="container">
        <p><b>Note: </b> In order to prevent identification of a patient or a participant, access to germline data is controlled, You can obtain access to the germline data after completing the following registration process. The dbGENVOC Data Access Committee (DACO) will review the research proposal and determine whether access can be provided. The procedure of determination normally is about <mark>five working days</mark>, after submission of the registration form.
<br>
Data on somatic variants are freely accessible.
</p>
    </div>
    <div class="container wrapper">
        <h2>Sign Up</h2>
        <p>Please fill this form to create an account.</p>
        <br>
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
    <?php echo csrf_field(); ?>
        <div class="form-group <?php echo (!empty($nameErr)) ? 'has-error' : ''; ?>">
        <label>Name</label>
        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>">
        <span class="help-block" style="color:red;font-weight:bold"><?php echo $nameErr; ?></span>
        </div>
        <div class="form-group <?php echo (!empty($emailErr)) ? 'has-error' : ''; ?>">
        <label>E-mail</label>
        <input type="text" name="email" class="form-control" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
        <span class="help-block" style="color:red;font-weight:bold"><?php echo $emailErr; ?></span>
        </div>
        <div class="form-group <?php echo (!empty($designationErr)) ? 'has-error' : ''; ?>">
    <label>Designation</label>
        <input type="text" name="designation" class="form-control" value="<?php echo htmlspecialchars($designation, ENT_QUOTES, 'UTF-8'); ?>">
        <span class="help-block" style="color:red;font-weight:bold"><?php echo $designationErr; ?></span>
        </div>
        <div class="form-group <?php echo (!empty($affiliationErr)) ? 'has-error' : ''; ?>">
        <label>Affiliation</label>
        <input type="text" name="affiliation" class="form-control" value="<?php echo htmlspecialchars($affiliation, ENT_QUOTES, 'UTF-8'); ?>">
        <span class="help-block" style="color:red;font-weight:bold"><?php echo $affiliationErr; ?></span>
        </div>
        <div class="form-group <?php echo (!empty($phoneErr)) ? 'has-error' : ''; ?>">
        <label>Phone</label>
        <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>">
        <span class="help-block" style="color:red;font-weight:bold"><?php echo $phoneErr; ?></span>
        </div>

            <div class="form-group <?php echo (!empty($researchErr)) ? 'has-error' : ''; ?>">
                <label>Research details <br> (To be provided in a structured manner: Introduction, Research questions, Identification of questions to answer which dbGENVOC germline data are required.)</label>
                <textarea name="research" class="form-control" rows="6" cols="100" wrap="hard" placeholder="word limit: 5000"><?php echo htmlspecialchars($research, ENT_QUOTES, 'UTF-8'); ?></textarea>
                <span class="help-block"><?php //echo $researchErr; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($username_err)) ? 'has-error' : ''; ?>">
                <label>Username</label>
                <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>">
                <span class="help-block" style="color:red;font-weight:bold"><?php echo $username_err; ?></span>
            </div>
        <div class="form-group <?php echo (!empty($captcha_err)) ? 'has-error' : ''; ?>">
                <label>Enter the text as shown below<font color="red">*</font></label>
                <img src="/dbgenvoc/auth/captcha.php" alt="CAPTCHA verification code" /> <input type="text" name="captcha" class="form-control">
                <span class="help-block" style="color:red;font-weight:bold"><?php echo $captcha_err; ?></span>
            </div>
    <div class="form-group">
            <input type="submit" class="btn btn-primary" value="Submit">
                <input type="reset" class="btn btn-default" value="Reset">
    </div>
            <p>Already have an account? <a href="/dbgenvoc/auth/login.php">Login here</a>.</p>
        </form>
    </div>
</body>
</html>
