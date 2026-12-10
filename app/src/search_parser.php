<?php
/**
 * Search-term parser for dbGENVOC.
 *
 * Classifies a raw search term as a genomic-region search, a multi-gene
 * search or a single gene/sample search, and returns the SQL WHERE clause
 * plus bound parameters shared by all COUNT/SELECT queries in results.php.
 *
 * Chromosomes 1-22, X, Y and M are supported. The pre-2026 inline regex
 * (`chr[1-9XY]+`) could not match "chr10"/"chr20", so those region searches
 * silently fell through to the gene branch and returned empty results.
 */

/**
 * Parse a raw search term into a WHERE clause + parameters.
 *
 * @param string $raw_name Trimmed search term from the query string.
 * @param string $db_ci   Case-insensitivity suffix (' COLLATE NOCASE' on SQLite).
 * @return array On validation failure the array carries an 'error' HTML
 *               fragment (safe to echo) that the caller must exit after.
 *               On success: 'where' (SQL fragment), 'params' (bound values),
 *               'type' ('region'|'genes'|'gene'), and for region searches
 *               also 'chr', 'start', 'end' (last parsed region, as strings).
 */
function dbgenvoc_parse_search(string $raw_name, string $db_ci = ''): array
{
    $safe_name = htmlspecialchars($raw_name, ENT_QUOTES, 'UTF-8');

    // Genomic region search: one or more "chrN:start-end" / "chrN:pos" tokens.
    if (preg_match("/chr(1[0-9]?|2[0-2]?|X|Y|M)[\:\-\s](\d+|(\d+[\:\-]\d+)[,\s\n]chr)/", $raw_name) == 1) {
        $keywordary = preg_split("/[,\s\n]+/", $raw_name);
        $nr = 1;
        $region_clauses = [];
        $params = [];
        $last = array('chr' => "''", 'start' => "''", 'end' => "''");
        foreach ($keywordary as $search) {
            $keys = trim($search);
            if (preg_match("/^chr(1[0-9]?|2[0-2]?|X|Y|M)[\:\-](\d+|(\d+[\:\-]\d+))/", $keys) == 1) {
                $search_arr = preg_split("/[\:\-]+/", $keys);
                $chr = $search_arr[0];
                $start = (int)($search_arr[1] ?? 0);
                $end_raw = $search_arr[2] ?? '';
                $end = ($end_raw === '') ? $start : (int)$end_raw;
                if ($end - $start > 100000 && $nr == 1) {
                    return array('error' => "<h5 class='text-center'>Please submit a region of at most 100 kb. Region is too large.\n<mark> " . htmlspecialchars("$chr: $start-$end", ENT_QUOTES, 'UTF-8') . "</mark></h5>");
                } elseif ($end - $start > 110 && $nr > 1) {
                    return array('error' => "<h5 class='text-center'>For Multi-region search, please submit a region of at most 110 bp. This region is too large.\n<mark> " . htmlspecialchars("$chr: $start-$end", ENT_QUOTES, 'UTF-8') . "</mark></h5>");
                } elseif ($start > $end) {
                    return array('error' => "<h5 class='text-center'>Invalid Region:<mark> " . htmlspecialchars("$chr: $start-$end", ENT_QUOTES, 'UTF-8') . "</mark></h5>");
                } elseif ($nr > 100) {
                    return array('error' => "<h5 class='text-center'>For Multi-region search, maximum<mark> 100</mark> region is allowed</h5>");
                }
                $region_clauses[] = "(chrom = ? AND start BETWEEN ? AND ? AND end BETWEEN ? AND ?)";
                array_push($params, $chr, $start, $end, $start, $end);
                $last = array('chr' => $chr, 'start' => (string)$start, 'end' => (string)$end);
                $nr++;
            }
        }
        if (empty($region_clauses)) {
            return array('error' => "<p><h5 class='text-center'>Please change your search term <mark>" . $safe_name . "</mark>. Invalid genomic region.</h5></p>");
        }
        return array('type' => 'region', 'where' => implode(" OR ", $region_clauses), 'params' => $params) + $last;
    }

    // Multi-gene search: comma/space separated gene names.
    if (preg_match('/[,\s\n]/', $raw_name) == 1) {
        $keywordary = preg_split("/[\s\n,]+/", $raw_name);
        $gene_terms = array_values(array_unique(array_filter(array_map('trim', $keywordary), function ($v) {
            return $v !== '';
        })));
        if (empty($gene_terms)) {
            return array('error' => "<h5 class='text-center'>Please enter search term</h5>");
        }
        if (count($gene_terms) > 600) {
            return array('error' => "<h5 class='text-center'>For Multi-gene search, maximum <mark>600</mark> genes are allowed.</h5>");
        }
        $placeholders = implode(',', array_fill(0, count($gene_terms), '?'));
        return array('type' => 'genes', 'where' => "gene" . $db_ci . " IN ($placeholders)", 'params' => $gene_terms);
    }

    // Single gene (or, as a fallback in results.php, sample id) search.
    return array('type' => 'gene', 'where' => "gene = ?" . $db_ci, 'params' => array($raw_name));
}
