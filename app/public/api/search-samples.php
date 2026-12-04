<?php
session_start();

require_once __DIR__ . '/../../src/db.php';

$term = trim($_REQUEST['term'] ?? '');

if ($term !== '') {
    if (preg_match("/[1-9]+\:|\-[0-9]+\-[0-9].]/", $term) === 1) {
        $_SESSION["search"] = $term;
    } else {
        $sql = "SELECT sample_id FROM samplelist WHERE sample_id LIKE ? LIMIT 5";
        $stmt = db()->prepare($sql);
        $stmt->execute([$term . '%']);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<p>" . htmlspecialchars($row['sample_id']) . "</p>";
        }
    }
}
