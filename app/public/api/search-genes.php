<?php
require_once __DIR__ . '/../../src/db.php';

$term = trim($_REQUEST['term'] ?? '');

if ($term !== '') {
    if (preg_match("/[1-9]+\:|\-[0-9]+\-[0-9].]/", $term) === 1) {
        session_start();
        $_SESSION["search"] = $term;
    } else {
        header('Cache-Control: public, max-age=86400');
        $sql = "SELECT gene FROM genelist WHERE gene LIKE ? LIMIT 5";
        $stmt = db()->prepare($sql);
        $stmt->execute([$term . '%']);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<p>" . htmlspecialchars($row['gene']) . "</p>";
        }
    }
}
