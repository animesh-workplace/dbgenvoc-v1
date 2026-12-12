<!DOCTYPE html>
<html lang="en">
<head>
<?php
$page_title = 'Verify Account | dbGENVOC - Database of Genomic Variants of Oral Cancer';
$page_robots = 'noindex, nofollow';
require __DIR__ . '/../../src/partials/seo-head.php';
?>
    <link rel="stylesheet" href="/dbgenvoc/assets/css/vendor/bootstrap.min.css">
    <style type="text/css">
        body { font: 14px sans-serif; }
        .wrapper { width: 100%; max-width: 400px; padding: 20px; }
    </style>
</head>
<body>
<div id="wrap" class="container mt-4">
<?php
require_once __DIR__ . '/../../src/db.php';
$user_db = db_users();

if (!empty($_GET['email']) && !empty($_GET['hash'])) {
    $email = $_GET['email'];
    $hash = $_GET['hash'];
    $stmt = $user_db->prepare("SELECT email, hash, active FROM users WHERE email=? AND hash=? AND active='0'");
    $stmt->execute([$email, $hash]);
    $match = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($match) {
        $upd = $user_db->prepare("UPDATE users SET active='1' WHERE email=? AND hash=? AND active='0'");
        $upd->execute([$email, $hash]);
        echo '<div class="statusmsg">Your account has been activated, you can now <a href="/dbgenvoc/auth/login.php">login</a>.</div>';
    } else {
        echo '<div class="statusmsg">The url is either invalid or you already have activated your account.</div>';
    }
} else {
    echo '<div class="statusmsg">Invalid approach, please use the link that has been sent to your email.</div>';
}
?>
</div>
</body>
</html>
