<?php
session_start();
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: /dbgenvoc/");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php
$page_title = 'Registration Request | dbGENVOC - Database of Genomic Variants of Oral Cancer';
$page_robots = 'noindex, nofollow';
require __DIR__ . '/../../src/partials/seo-head.php';
?>
    <link rel="stylesheet" href="/dbgenvoc/assets/css/vendor/bootstrap.min.css">
    <script src="/dbgenvoc/assets/js/vendor/jquery.min.js"></script>
    <script src="/dbgenvoc/assets/js/vendor/popper.min.js"></script>
    <script src="/dbgenvoc/assets/js/vendor/bootstrap.min.js"></script>
</head>
<body>
<?php require __DIR__ . '/../../src/partials/navbar.php'; ?>
<br><br><br><br><br><br><br><br>

<div class="container" style="border: 0.01px solid #ccc">
    <p class="font-weight-bold">
        We appreciate your interest in dbGENVOC germline data. The dbGENVOC Data Access Committee (DACO) will review the research proposal and determine whether access can be provided. The procedure of determination normally is about <mark>five working days</mark>, after submission of the registration form. We will contact you with login credentials through email: <a href="mailto:dbgenvoc-daco@nibmg.ac.in">dbgenvoc-daco@nibmg.ac.in</a> after successful fulfillment of all the requirements. Thank you.
    </p>
</div>
<br><br><br><br><br><br><br><br><br><br>
</body>
</html>
