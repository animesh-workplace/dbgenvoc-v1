<?php
require_once __DIR__ . '/../../src/db.php';

$term = trim($_REQUEST['term'] ?? '');

if ($term !== '') {
    if (preg_match("/[1-9]+\:|\-[0-9]+\-[0-9].]/", $term) === 1) {
        session_start();
        $_SESSION["search"] = $term;
    } else {
        header('Cache-Control: public, max-age=86400');
        $sql = "SELECT pathway_name, path_gene FROM pathway WHERE pathway_name LIKE ? LIMIT 5";
        $stmt = db()->prepare($sql);
        $stmt->execute([$term . '%']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) > 0) {
            foreach ($rows as $row) {
                echo "<p>" . htmlspecialchars($row["pathway_name"]) . " Pathway<br> Genes: " . htmlspecialchars($row["path_gene"]) . "</p>";
            }
        }
    }
}
