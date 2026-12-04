<?php
$time1 = microtime(true);
$has_session = !empty($_COOKIE[session_name()]) || $_SERVER['REQUEST_METHOD'] === 'POST';
if ($has_session) {
    session_start();
    header("Cache-Control: private, no-store");
    header("Expires: -1");
} else {
    header("Cache-Control: public, max-age=3600");
}
if (array_key_exists('exgm', $_POST) || array_key_exists('tgm', $_POST) || array_key_exists('wgm', $_POST)) {
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        header("location: /dbgenvoc/auth/login.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>dbGENVOC search result</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php require_once __DIR__ . "/../src/partials/head-assets.php"; ?>
    <script src="/dbgenvoc/assets/js/charts/dom-helpers.js"></script>
    <script src="/dbgenvoc/assets/js/charts/variant-class.js"></script>
    <script src="/dbgenvoc/assets/js/charts/variant-type.js"></script>
    <script src="/dbgenvoc/assets/js/charts/snv-class.js"></script>
    <script src="/dbgenvoc/assets/js/charts/lollipop.js"></script>

    <script>
        $(document).ready(function () {
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>

    <script async defer data-website-id="7f9bae7a-c618-4f0f-8005-d349a56e8fed"
        src="https://research.nibmg.ac.in/umami/script.js"></script>
</head>


<body>
    <?php require __DIR__ . '/../src/partials/navbar.php'; ?><br><br><br><br><br>

    <div class="container wrapper">
        <button onclick="history.go(-1);">Return to previous page</button>
    </div>
    <h4 class="text-center">Search results</h4>
    <br><br>
    <style>
        .row>div {
            outline: 0.01px solid #ccc;
            padding: 30;
            margin-bottom: 0.01px;
            margin-top: 0.01px;
        }
    </style>

    <style>
        p {
            word-break: break-all;
        }
    </style>

    <?php
    // Shared PDO connection (SQLite or MySQL via DB_DRIVER); replaces the
    // external db-link.ini + per-page mysqli_connect() calls.
    require_once __DIR__ . "/../src/db.php";
    function h($v) { return htmlspecialchars((string)($v ?? ""), ENT_QUOTES, "UTF-8"); }
    $link = db();
    $con = $link;
    $counts_done = false; // set true when COUNT(*) queries already ran for this request
    $json_array = [];
    $structure_array = [];
    $ex_som = 0;
    $ex_germ = 0;
    $ta_som = 0;
    $ta_germ = 0;
    $wg_som = 0;
    $wg_germ = 0;
    $tcga_es = 0;
    $jr_es = 0;
    $table = "";
    $samplegraph = 0;
    $chr = "''";
    $start = "''";
    $end = "''";
    $other = "";
    $query_params = [];
    if ($_SERVER["REQUEST_METHOD"] == "GET" || ($_SESSION["load"] ?? 0) == 1) {
        $raw_name = trim((string)($_GET["name"] ?? ''), " ");
        $safe_name = htmlspecialchars($raw_name, ENT_QUOTES, 'UTF-8');
        $pattern = '/^[.:_\-0-9A-Za-zÁ-Úá-úàÀÜü\s\n,]+$/';
        if (empty($raw_name)) {
            echo "<h5 class='text-center'>Please enter search term</h5>";
            exit();
        } elseif (preg_match($pattern, $raw_name) != 1) {
            echo "<p><h5 class='text-center'>Please change your search term <mark> " . $safe_name . " </mark>. It did not match with any gene or genome region.</h5></p>";
            exit();
        } elseif (preg_match("/chr[1-9XY]+[\:\-\s](\d+|(\d+[\:\-]\d+)[,\s\n]chr)/", $raw_name) == 1) {
            $keywordary = preg_split("/[,\s\n]+/", $raw_name);
            $nr = 1;
            $region_clauses = [];
            $query_params = [];
            foreach ($keywordary as $search) {
                $keys = trim($search);
                if (preg_match("/^chr[1-9XY]+[\:\-](\d+|(\d+[\:\-]\d+))/", $keys) == 1) {
                    $position = trim($keys, " ");
                    $search_arr = preg_split("/[\:\-]+/", $position);
                    $chr = $search_arr[0];
                    $start = (int)($search_arr[1] ?? 0);
                    $end_raw = $search_arr[2] ?? '';
                    $end = ($end_raw === '') ? $start : (int)$end_raw;
                    if ($end - $start > 100000 && $nr == 1) {
                        echo "<h5 class='text-center'>Please submit a region of at most 100 kb. Region is too large.\n<mark> " . htmlspecialchars("$chr: $start-$end", ENT_QUOTES, 'UTF-8') . "</mark></h5>";
                        exit();
                    } elseif ($end - $start > 110 && $nr > 1) {
                        echo "<h5 class='text-center'>For Multi-region search, please submit a region of at most 110 bp. This region is too large.\n<mark> " . htmlspecialchars("$chr: $start-$end", ENT_QUOTES, 'UTF-8') . "</mark></h5>";
                        exit();
                    } elseif ($start > $end) {
                        echo "<h5 class='text-center'>Invalid Region:<mark> " . htmlspecialchars("$chr: $start-$end", ENT_QUOTES, 'UTF-8') . "</mark></h5>";
                        exit();
                    } elseif ($nr > 100) {
                        echo "<h5 class='text-center'>For Multi-region search, maximum<mark> 100</mark> region is allowed</h5>";
                        exit();
                    }
                    $region_clauses[] = "(chrom = ? AND start BETWEEN ? AND ? AND end BETWEEN ? AND ?)";
                    array_push($query_params, $chr, $start, $end, $start, $end);
                    $nr++;
                }
            }
            if (empty($region_clauses)) {
                echo "<p><h5 class='text-center'>Please change your search term <mark>" . $safe_name . "</mark>. Invalid genomic region.</h5></p>";
                exit();
            }
            $where_sql = implode(" OR ", $region_clauses);
            $es = "select count(*) from exome_somatic where $where_sql";
            $eg = "select count(*) from exome_germline where $where_sql";
            $ws = "select count(*) from wg_somatic where $where_sql";
            $wg = "select count(*) from wg_germline where $where_sql";
            $tcga = "select count(*) from es_tcga where $where_sql";
            $esj = "select count(*) from es_journal where $where_sql";

            $es1 = "select esm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from exome_somatic where $where_sql";
            $eg1 = "select egm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from exome_germline where $where_sql";
            $ws1 = "select wsm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from wg_somatic where $where_sql";
            $wg1 = "select wgm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from wg_germline where $where_sql";
            $tcga1 = "select tcga_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_tcga where $where_sql";
            $esj1 = "select esj_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_journal where $where_sql";

        } elseif (preg_match('/[,\s\n]/', $raw_name) == 1) {
            $keywordary = preg_split("/[\s\n,]+/", $raw_name);
            $gene_terms = array_values(array_unique(array_filter(array_map('trim', $keywordary), function ($v) {
                return $v !== '';
            })));
            if (empty($gene_terms)) {
                echo "<h5 class='text-center'>Please enter search term</h5>";
                exit();
            }
            if (count($gene_terms) > 600) {
                echo "<h5 class='text-center'>For Multi-gene search, maximum <mark>600</mark> genes are allowed.</h5>";
                exit();
            }
            $placeholders = implode(',', array_fill(0, count($gene_terms), '?'));
            $query_params = $gene_terms;
            $where_sql = "gene" . DB_CI . " IN ($placeholders)";

            $es = "select count(*) from exome_somatic where $where_sql";
            $eg = "select count(*) from exome_germline where $where_sql";
            $ws = "select count(*) from wg_somatic where $where_sql";
            $wg = "select count(*) from wg_germline where $where_sql";
            $tcga = "select count(*) from es_tcga where $where_sql";
            $esj = "select count(*) from es_journal where $where_sql";

            $es1 = "select esm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from exome_somatic where $where_sql";
            $eg1 = "select egm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from exome_germline where $where_sql";
            $ws1 = "select wsm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from wg_somatic where $where_sql";
            $wg1 = "select wgm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from wg_germline where $where_sql";
            $tcga1 = "select tcga_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_tcga where $where_sql";
            $esj1 = "select esj_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_journal where $where_sql";

        } else {
            $search = $raw_name;
            $query_params = [$search];
            $es = "select count(*) from exome_somatic where gene = ?" . DB_CI;
            $eg = "select count(*) from exome_germline where gene = ?" . DB_CI;
            $ws = "select count(*) from wg_somatic where gene = ?" . DB_CI;
            $wg = "select count(*) from wg_germline where gene = ?" . DB_CI;
            $tcga = "select count(*) from es_tcga where gene = ?" . DB_CI;
            $esj = "select count(*) from es_journal where gene = ?" . DB_CI;

            $es1 = "select esm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from exome_somatic where gene = ?" . DB_CI;
            $eg1 = "select egm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from exome_germline where gene = ?" . DB_CI;
            $ws1 = "select wsm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from wg_somatic where gene = ?" . DB_CI;
            $wg1 = "select wgm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from wg_germline where gene = ?" . DB_CI;
            $tcga1 = "select tcga_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_tcga where gene = ?" . DB_CI;
            $esj1 = "select esj_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_journal where gene = ?" . DB_CI;

            //patient's data
            $counts_done = true; // counts computed here; the "//b:" block below can skip them
            $result = db_query($con, $es, $query_params);
            $row = db_fetch_array($result);
            $ex_som = $row[0];
            $result = db_query($con, $eg, $query_params);
            $row = db_fetch_array($result);
            $ex_germ = $row[0];
            $result = db_query($con, $ws, $query_params);
            $row = db_fetch_array($result);
            $wg_som = $row[0];
            $result = db_query($con, $wg, $query_params);
            $row = db_fetch_array($result);
            $wg_germ = $row[0];
            $result = db_query($con, $tcga, $query_params);
            $row = db_fetch_array($result);
            $tcga_es = $row[0];
            $result = db_query($con, $esj, $query_params);
            $row = db_fetch_array($result);
            $jr_es = $row[0];
            if ($ex_som == 0 && $ex_germ == 0 && $wg_som == 0 && $wg_germ == 0 && $tcga_es == 0 && $jr_es == 0) {
                $es = "select count(*) from exome_somatic where sample_id = ?" . DB_CI;
                $eg = "select count(*) from exome_germline where sample_id = ?" . DB_CI;
                $ws = "select count(*) from wg_somatic where sample_id = ?" . DB_CI;
                $wg = "select count(*) from wg_germline where sample_id = ?" . DB_CI;
                $tcga = "select count(*) from es_tcga where tumor_sample_barcode = ?" . DB_CI;
                $esj = "select count(*) from es_journal where tumor_sample_barcode = ?" . DB_CI;

                $es1 = "select esm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from exome_somatic where sample_id = ?" . DB_CI;
                $eg1 = "select egm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from exome_germline where sample_id = ?" . DB_CI;
                $ws1 = "select wsm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from wg_somatic where sample_id = ?" . DB_CI;
                $wg1 = "select wgm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from wg_germline where sample_id = ?" . DB_CI;

                $tcga1 = "select tcga_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_tcga where tumor_sample_barcode = ?" . DB_CI;
                $esj1 = "select esj_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_journal where tumor_sample_barcode = ?" . DB_CI;

                $samplegraph = 1;
            }

        }

        //b: (counts were already computed above for single-gene searches;
        // only run them again for region/multi-gene searches or after the
        // sample-id fallback redefined the queries - was always re-run, doubling
        // the COUNT(*) queries on every page load)
        if (!$counts_done || (isset($samplegraph) && $samplegraph == 1)) {

            $result = db_query($con, $es, $query_params);
            $row = db_fetch_array($result);
            $ex_som = $row[0];
            $result = db_query($con, $eg, $query_params);
            $row = db_fetch_array($result);
            $ex_germ = $row[0];
            $result = db_query($con, $ws, $query_params);
            $row = db_fetch_array($result);
            $wg_som = $row[0];
            $result = db_query($con, $wg, $query_params);
            $row = db_fetch_array($result);
            $wg_germ = $row[0];
            $result = db_query($con, $tcga, $query_params);
            $row = db_fetch_array($result);
            $tcga_es = $row[0];
            $result = db_query($con, $esj, $query_params);
            $row = db_fetch_array($result);
            $jr_es = $row[0];
        }
        if ($ex_som == 0 && $ex_germ == 0 && $wg_som == 0 && $wg_germ == 0 && $tcga_es == 0 && $jr_es == 0)
        {
            echo "<p><h5 class='text-center'>Please change your search term <mark>" . $safe_name . "</mark>. It is not showing any result from dbGENVOC database.</h5></p>";
            die;
        }

    }
    echo "<div class='container'>
<div class='row'>
<div class='col bg-light'>
<h6 class='align-self-center mt-0' style='text-align: center;padding-top: 7px;padding-bottom: 7px;'>Exome</h6>
<div class='row'>
<div class='col' style='text-align: center;padding-top: 7px;padding-bottom: 7px;'>";
    if (($ex_som > 0 || $tcga_es > 0 || $jr_es > 0) && $_SERVER["REQUEST_METHOD"] == "GET") {
        echo "<form method='post'><button type='submit' name='exsm' class='btn btn-outline-info active btn-sm'>Somatic</button></form>";
        //echo "OCVDb:($ex_som hits); TCGA:($tcga_es hits)";
        $table = "Exome Somatic";
        $sqltable = "exome_somatic";
    } elseif (($ex_som > 0 || $tcga_es > 0 || $jr_es > 0) && array_key_exists('exsm', $_POST)) {
        $table = "Exome Somatic";
        $sqltable = "exome_somatic";
        echo "<form method='post'><button type='submit' name='exsm' class='btn btn-outline-info active btn-sm'>Somatic</button></form>";
    } elseif (($ex_som > 0 || $tcga_es > 0 || $jr_es > 0) && !($_SESSION["load"] ?? 0) == 0 && !array_key_exists('exsm', $_POST)) {
        echo "<form method='post'><button type='submit' name='exsm' class='btn btn-outline-info btn-sm'>Somatic</button></form>";
    } else {
        echo "<form method='post'><button type='submit' name='exsm' class='btn btn-light btn-sm' disabled>Somatic: no records found</button></form>";
    }

    //echo "</div>
//<div class='col'>";

    //if($ex_germ > 0 && $ex_som==0 && $tcga_es==0 && $jr_es ==0 && $ta_som==0 && $wg_som==0 && $_SERVER["REQUEST_METHOD"] == "GET")
//{echo "<form method='post'><button type='submit' name='exgm' class='btn btn-outline-info active btn-sm'>Germline</button></form>";
//$table="Exome Germline";
//$sqltable="exome_germline";}
//elseif(($ex_germ > 0 || $eg_jr > 0) && $_SESSION["load"]==0)
//elseif($ex_germ > 0 && $_SERVER["REQUEST_METHOD"] == "GET")
//{//$table="Exome Germline";
//echo "<form method='post'><button type='submit' name='exgm' class='btn btn-outline-info btn-sm'>Germline</button></form>";
//}
//elseif($ex_germ > 0 && array_key_exists('exgm', $_POST))
//{$table="Exome Germline";
//$sqltable="exome_germline";
//echo "<form method='post'><button type='submit' name='exgm' class='btn btn-outline-info active btn-sm'>Germline</button></form>";
//}
//elseif($ex_germ > 0 && !$_SESSION["load"]==0 && !array_key_exists('exgm', $_POST))
//{echo "<form method='post'><button type='submit' name='exgm' class='btn btn-outline-info btn-sm'>Germline</button></form>";}
//else {echo "<form method='post'><button type='submit' name='exgm' class='btn btn-light btn-sm' disabled>Germline: no records found</button></form>";}


    echo "</div></div></div>";


    /*
    echo "<div class='col bg-light'>
    <h6 class='align-self-center mt-0'>Targeted</h6>
    <div class='row'>
    <div class='col'>";

    //if($ta_som > 0 && $ex_som==0 && $_SESSION["load"]==0)
    if($ta_som > 0 && $ex_som==0 && $_SERVER["REQUEST_METHOD"] == "GET")
    {echo "<form method='post'><button type='submit' name='tsm' class='btn btn-outline-info active btn-sm'>Somatic</button></form>";
    $table="Targeted Somatic";
    $sqltable="targeted_somatic";}
    //elseif($ta_som > 0 && $_SESSION["load"]==0)
    elseif($ta_som > 0 && $_SERVER["REQUEST_METHOD"] == "GET")
    {echo "<form method='post'><button type='submit' name='tsm' class='btn btn-outline-info btn-sm'>Somatic</button></form>";}
    elseif($ta_som > 0 && array_key_exists('tsm', $_POST))
    {$table="Targeted Somatic";
    $sqltable="targeted_somatic";
    echo "<form method='post'><button type='submit' name='tsm' class='btn btn-outline-info active btn-sm'>Somatic</button></form>";}
    elseif($ta_som > 0 && !$_SESSION["load"]==0 && !array_key_exists('tsm', $_POST))
    {echo "<form method='post'><button type='submit' name='tsm' class='btn btn-outline-info btn-sm'>Somatic</button></form>";}
    else {echo "<form method='post'><button type='submit' name='tsm' class='btn btn-light btn-sm' disabled>Somatic: no records found</button></form>";}

    echo "</div>
    <div class='col'>";

    if($ta_germ > 0 && $ex_som ==0 && $ex_germ==0 && $ta_som==0 && $wg_som==0 && $_SERVER["REQUEST_METHOD"] == "GET")
    {echo "<form method='post'><button type='submit' name='tgm' class='btn btn-outline-info active btn-sm'>Germline</button></form>";
    $table="Targeted Germline";
    $sqltable="targeted_germline";}
    elseif($ta_germ > 0 && $_SERVER["REQUEST_METHOD"] == "GET")
    {echo "<form method='post'><button type='submit' name='tgm' class='btn btn-outline-info btn-sm'>Germline</button></form>";}
    elseif($ta_germ > 0 && array_key_exists('tgm', $_POST))
    {$table="Targeted Germline";
    $sqltable="targeted_germline";
    echo "<form method='post'><button type='submit' name='tgm' class='btn btn-outline-info active btn-sm'>Germline</button></form>";}
    elseif($ta_germ > 0 && !$_SESSION["load"]==0 && !array_key_exists('tgm', $_POST))
    {echo "<form method='post'><button type='submit' name='tgm' class='btn btn-outline-info btn-sm'>Germline</button></form>";}
    else {echo "<form method='post'><button type='submit' name='tgm' class='btn btn-light btn-sm' disabled>Germline: no records found</button></form>";}

    echo "</div></div></div>";
    */
    echo "<div class='col bg-light'>
<h6 class='align-self-center mt-0' style='text-align: center;padding-top: 7px;padding-bottom: 7px;'>Whole Genome</h6>
<div class='row'>
<div class='col' style='text-align: center;padding-top: 7px;padding-bottom: 7px;'>";

    if ($wg_som > 0 && $ex_som == 0 && $ta_som == 0 && $tcga_es == 0 && $jr_es == 0 && $_SERVER["REQUEST_METHOD"] == "GET") {
        echo "<form method='post'><button type='submit' name='wsm' class='btn btn-outline-info active btn-sm'>Somatic</button></form>";
        $table = "Whole Genome Somatic";
        $sqltable = "wg_somatic";
    }
    //elseif($wg_som > 0 && $_SESSION["load"]==0)
    elseif ($wg_som > 0 && $_SERVER["REQUEST_METHOD"] == "GET") {
        echo "<form method='post'><button type='submit' name='wsm' class='btn btn-outline-info btn-sm'>Somatic</button></form>";
    } elseif ($wg_som > 0 && array_key_exists('wsm', $_POST)) {
        $table = "Whole Genome Somatic";
        $sqltable = "wg_somatic_nibmg";
        echo "<form method='post'><button type='submit' name='wsm' class='btn btn-outline-info active btn-sm'>Somatic</button></form>";
    } elseif ($wg_som > 0 && !($_SESSION["load"] ?? 0) == 0 && !array_key_exists('wsm', $_POST)) {
        echo "<form method='post'><button type='submit' name='wsm' class='btn btn-outline-info btn-sm'>Somatic</button></form>";
    } else {
        echo "<form method='post'><button type='submit' name='wsm' class='btn btn-light btn-sm' disabled>Somatic: no records found</button></form>";
    }

    //echo+ "</div>
//<div class='col'>";

    //if($wg_germ > 0 && $ex_som==0 && $ex_germ==0 && $ta_som==0 && $ta_germ==0 && $wg_som==0 && $_SESSION["load"]==0)
//if($wg_germ > 0 && $ex_som==0 && $ex_germ==0 && $ta_som==0 && $ta_germ==0 && $wg_som==0 && $tcga_es==0 && $jr_es ==0 && $_SERVER["REQUEST_METHOD"] == "GET")
//{
    //echo "<form method='post'><button type='submit' name='wgm' class='btn btn-outline-info active btn-sm'>Germline</button></form>";
//$table="Whole Genome Germline";
//	$sqltable="wg_germline";
//}
//elseif($wg_germ > 0 && $_SESSION["load"]==0)
//elseif($wg_germ > 0 && $_SERVER["REQUEST_METHOD"] == "GET")
//{
    //echo "<form method='post'><button type='submit' name='wgm' class='btn btn-outline-info btn-sm'>Germline</button></form>";
//}
//elseif($wg_germ > 0 && array_key_exists('wgm', $_POST))
//{
    //$table="Whole Genome Germline";
//$sqltable="wg_germline";

    //echo "<form method='post'><button type='submit' name='wgm' class='btn btn-outline-info active btn-sm'>Germline</button></form>";

    //}

    //elseif($wg_germ > 0 && !$_SESSION["load"]==0 && !array_key_exists('wgm', $_POST))
//{
    //echo "<form method='post'><button type='submit' name='wgm' class='btn btn-outline-info btn-sm'>Germline</button></form>";
//}
//else {
    //echo "<form method='post'><button type='submit' name='wgm' class='btn btn-light btn-sm' disabled>Germline: no records found</button></form>";
//}

    //echo "</div></div></div>


    echo "</div></div></div></div>
</div>
<br><br><br>
<div class='container-fluid'>
<ul class='list-group list-group-flush' height='10%'>
    <li class='list-group-item list-group-item-info'><h5 class='text-center'>Variations from dbGENVOC</h5></li>
</ul>
<br><br></div><div class='container'>";
    //if($ex_som>0||$ta_som>0||$wg_som>0||$ex_germ>0||$ta_germ>0||$wg_germ>0){
    $display_name = h($_GET["name"] ?? '');
    if (strpos($_GET["name"] ?? '', 'Pathway Genes:') !== false) {
        $path_arr = preg_split("/Pathway Genes:/", $_GET["name"] ?? '');
        $pathname = h($path_arr[0] ?? '');
        $pathgene = h($path_arr[1] ?? '');
        if (($ex_som > 0 && $table == "Exome Somatic") || $ta_som > 0 || ($wg_som > 0 && $table == "Whole Genome Somatic") || ($ex_germ > 0 && $table == "Exome Germline") || $ta_germ > 0 || ($wg_germ > 0 && $table == "Whole Genome Germline")) {
            echo "
<h6 class='text-center'>
<p>Search term <a class='btn btn-md btn-info' data-toggle='tooltip' data-placement='right' title='" . $pathgene . "'><b>" . $pathname . " pathway</b></a> returned results from <mark>" . h($table) . "</mark> dbGENVOC section.</p>
<br><br><b>OSCC_GB:</b> Gingivo-buccal oral squamous cell carcinoma
</h6>
 </div>";
        } else {
            echo "<h6 class='text-center'>
<p>Search term <a class='btn btn-md btn-info' role='button' data-toggle='tooltip' data-placement='right' title='" . $pathgene . "' ><b>" . $pathname . " pathway</b></a> returned <b>NO</b> results from <mark>" . h($table) . "</mark> dbGENVOC section.</p></h6></div>";
        }
    } else {
        if (($ex_som > 0 && $table == "Exome Somatic") || $ta_som > 0 || ($wg_som > 0 && $table == "Whole Genome Somatic") || ($ex_germ > 0 && $table == "Exome Germline") || $ta_germ > 0 || ($wg_germ > 0 && $table == "Whole Genome Germline")) {
            echo "
<h6 class='text-center'>
<p>Search term <mark>" . $display_name . "</mark> returned results from <mark>" . h($table) . "</mark> dbGENVOC section.</p>
<br><br><b>OSCC_GB:</b> Gingivo-buccal oral squamous cell carcinoma
</h6>
 </div>";
        } else {
            echo "<h6 class='text-center'>
<p>Search term <mark>" . $display_name . "</mark> returned <b>NO</b> results from <mark>" . h($table) . "</mark> dbGENVOC section.</p></h6></div>";
        }
    }
    //if($ex_som>0||$ta_som>0||$wg_som>0||$ex_germ>0||$ta_germ>0||$wg_germ>0)
//if($ex_som>0||$ta_som>0||$wg_som>0 )
    if (($ex_som > 0 && $table == "Exome Somatic") || $ta_som > 0 || ($wg_som > 0 && $table == "Whole Genome Somatic")) {//echo "$table";
        echo "<br>
<div class='container'>
<table id='' class='display nowrap table table-striped table-bordered table-sm' cellspacing='0' width='100%'>
<thead class='thead-light'><tr><th style='border: 0.1px solid #ccc' class='sortable'>DBID</th><th style='border: 0.1px solid #ccc'>Gene name</th><th style='border: 0.1px solid #ccc'>Entrez Id</th><th style='border: 0.1px solid #ccc'>Disease</th><th style='border: 0.1px solid #ccc'>Chrom</th><th style='border:0.1px solid #ccc'>Start</th><th style='border:0.1px solid #ccc'>End</th><th style='border:0.1px solid #ccc'>Genome change</th><th style='border:0.1px solid #ccc'>UCSC Browser</th><th style='border:0.1px solid #ccc'>cDNA change</th><th style='border:0.1px solid #ccc'>Codon change</th><th style='border:0.1px solid #ccc'>Protein change</th><th style='border:0.1px solid #ccc'>Variant class</th><th style='border:0.1px solid #ccc'>Variant type</th><th style='border:0.1px solid #ccc'>Referrence Allele</th><th style='border:0.1px solid #ccc'>Tumor Allele</th><th style='border: 0.1px solid #ccc'>dbSNP ID</th><th style='border:0.1px solid #ccc'>Sample id</th><th style='border:0.1px solid #ccc'>Annotation transcript</th><th style='border:0.1px solid #ccc'>Transcript strand</th><th style='border:0.1px solid #ccc'>Transcript exon</th><th style='border:0.1px solid #ccc'>Transcript position</th><th style='border:0.1px solid #ccc'>Reference</th></tr></thead><tbody>";
    } elseif (($ex_germ > 0 && $table == "Exome Germline") || $ta_germ > 0 || ($wg_germ > 0 && $table == "Whole Genome Germline")) {
        if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
            echo "<br><br><br>
        <div class='container'>
        <p class='text-dark'>Want to access germline data? Please <a href='/dbgenvoc/auth/login.php'>login</a>.</p>
        </div>";
        } else {

            //	echo "$table";
            echo "<br>
        <div class='container'>
        <table id='' class='display nowrap table table-striped table-bordered table-sm' cellspacing='0' width='100%'>
        <thead class='thead-light'><tr><th style='border: 0.1px solid #ccc' class='sortable'>DBID</th><th style='border: 0.1px solid #ccc'>Gene name</th><th style='border: 0.1px solid #ccc'>Entrez Id</th><th style='border: 0.1px solid #ccc'>Disease</th><th style='border: 0.1px solid #ccc'>Chrom</th><th style='border:0.1px solid #ccc'>Start</th><th style='border:0.1px solid #ccc'>End</th><th style='border:0.1px solid #ccc'>Genome change</th><th style='border:0.1px solid #ccc'>UCSC Browser</th><th style='border:0.1px solid #ccc'>cDNA change</th><th style='border:0.1px solid #ccc'>Codon change</th><th style='border:0.1px solid #ccc'>Protein change</th><th style='border:0.1px solid #ccc'>Variant class</th><th style='border:0.1px solid #ccc'>Variant type</th><th style='border:0.1px solid #ccc'>Referrence Allele</th><th style='border:0.1px solid #ccc'>Tumor Allele</th><th style='border: 0.1px solid #ccc'>dbSNP ID</th><th style='border:0.1px solid #ccc'>Sample id</th><th style='border:0.1px solid #ccc'>Annotation transcript</th><th style='border:0.1px solid #ccc'>Transcript strand</th><th style='border:0.1px solid #ccc'>Transcript exon</th><th style='border:0.1px solid #ccc'>Transcript position</th><th style='border:0.1px solid #ccc'>Reference</th></tr></thead><tbody>";
        }

    }

    if ($_SERVER["REQUEST_METHOD"] == "GET") {

        if ($ex_som > 0 && $table == "Exome Somatic") {
            ef_som();
            echo "</tbody></table>";
        }
        //elseif($ta_som > 0){tf_som();}
        elseif ($wg_som > 0 && $table == "Whole Genome Somatic") {
            wf_som();
        } elseif ($ex_germ > 0 && $table == "Exome Germline") {
            if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
                //echo "<br><br><br>
                //<div class='container'>
                //<p class='text-dark'>Want to access germline data? Please <a href='/dbgenvoc/auth/login.php'>login</a>.</p>
                //</div>";

                header("location: /dbgenvoc/auth/login.php");
                exit;
            } else {
                ef_germ();
            }
        }
        /*elseif($ta_germ > 0 ){
          if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
                       header("location: /dbgenvoc/auth/login.php");
                       exit;
                      }
          else{tf_germ();}
          }*/ elseif ($wg_germ > 0 && $table == "Whole Genome Germline") {
            if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
                header("location: /dbgenvoc/auth/login.php");
                exit;
            } else {
                wf_germ();
            }
        }
        $_SESSION["load"] = 1;
        echo "</tbody></table>";
    }

    if (array_key_exists('exsm', $_POST)) {
        ef_som();
        echo "</tbody></table>";
        $table = "Exome Somatic";
    }
    if (array_key_exists('exgm', $_POST)) {
        if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
            header("location: /dbgenvoc/auth/login.php");
            exit;
        }

        ef_germ();
        echo "</tbody></table>";
        $table = "Exome Germline";
    }
    /*
    if(array_key_exists('tsm', $_POST))
    {
            tf_som();
      echo "</tbody></table>";
    }
    if(array_key_exists('tgm', $_POST))
    {
    if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
        header("location: login.php");
       exit;
    }
            tf_germ();
      echo "</tbody></table>";
    }*/
    if (array_key_exists('wsm', $_POST)) {
        wf_som();
        echo "</tbody></table>";
        $table = "Whole Genome Somatic";
    }
    if (array_key_exists('wgm', $_POST)) {
        if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
            header("location: ../login.php");
            exit;
        }
        wf_germ();
        echo "</tbody></table>";
        $table = "Whole Genome Germline";
    }
    echo " </div><br>";


    //graph
    //if(($table="Whole Genome Somatic" && $samplegraph==1) || ($table="Whole Genome Germline" && $samplegraph==1) )
    if ($table == "Whole Genome Somatic" && $samplegraph == 1) {
        goto ns;
    }

    //if(($ex_som>0 && $table="Exome Somatic")||$ta_som>0||($wg_som>0 && $table=="Whole Genome Somatic")||$ex_germ>0||$ta_germ>0||$wg_germ>0){

    //if(($ex_som>0 && $table=="Exome Somatic") ||$ta_som>0||($wg_som>0 && $table=="Whole Genome Somatic")||($ex_germ>0 && $table=="Exome Germline")||$ta_germ>0||($wg_germ>0 && $table=="Whole Genome Germline")){
    if (($ex_som > 0 && $table == "Exome Somatic") || ($wg_som > 0 && $table == "Whole Genome Somatic") || ($ex_germ > 0 && $table == "Exome Germline") || ($wg_germ > 0 && $table == "Whole Genome Germline")) {
        echo "<br><br> <div class='container-fluid'>
 <ul class='list-group list-group-flush'>
    <li class='list-group-item list-group-item-info'><h5 class='text-center'>Graphical Representation of dbGENVOC variations</h5></li>
</ul>
</div> ";
    }
    ?>

    <br><br>
    <!-- barplot-->
    <?php
    ?>
    <?php //print json_encode($json_array); ?>

    <?php
    if (!empty($json_array) && sizeof($json_array) > 0) {
        $gene_name = array_values(array_unique($json_array['gene']));
        $structure_array = array();

        // One query for all genes (was one query per gene - N+1).
        $uprot = array();
        if (sizeof($gene_name) > 0) {
            $ph = implode(',', array_fill(0, sizeof($gene_name), '?'));
            $ust = $con->prepare("SELECT Row_Index, Hugo_Symbol, Accession_Id, Structure FROM uniprot_fixed WHERE Hugo_Symbol" . DB_CI . " IN ($ph)");
            $ust->execute($gene_name);
            while ($r = $ust->fetch(PDO::FETCH_ASSOC)) {
                if (!isset($uprot[$r['Hugo_Symbol']])) { $uprot[$r['Hugo_Symbol']] = $r; }
            }
            $ust->closeCursor();
        }
        foreach ($gene_name as $g) {
            if (isset($uprot[$g])) {
                $results = $uprot[$g];
                $structure_array['Row_Index'][] = $results['Row_Index'];
                $structure_array['gene'][] = $results['Hugo_Symbol'];
                $structure_array['Accession_Id'][] = $results['Accession_Id'];
                $structure_array['Structure'][] = $results['Structure'];
            }
        }
    }


    if (($ex_som > 0 && $table == "Exome Somatic") || $ta_som > 0 || ($wg_som > 0 && $table == "Whole Genome Somatic") || ($ex_germ > 0 && $table == "Exome Germline") || $ta_germ > 0 || ($wg_germ > 0 && $table == "Whole Genome Germline")) {
        echo "
<div class='container'>
<div class='d-flex flex-wrap align-items-start justify-content-center' id='normal_gene_color'></div>
        <br>
 <div class='row'>
      <div class='col'>  <div id='graph_for_new_variant_class'></div> </div>
      <div class='col'>  <div id='graph_for_variant_type'></div> </div>
      <div class='col'>  <div id='graph_for_snv_class'></div> </div>
    </div>
  </div>
<br><br>
  <div class='container'>
    <div class='tabs is-boxed is-fullwidth'>
      <ul id='normal_lollipop_genes_tab'>
      </ul>
    </div>
    <div class='container section' id='normal_lollipop_genes_content'>
    </div>
  </div>
";
    }
    ?>
    <script type="text/javascript">
        var arr = <?php print json_encode($json_array, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        if (arr != "") {
            var pfam_result_normal = <?php print json_encode($structure_array, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            prepareAndInitLollipop({
                prefix: "normal",
                data: arr,
                pfam: pfam_result_normal,
                showDiseaseRings: false
            });
            renderVariantTypeChart(arr, { selector: "#graph_for_variant_type", groupBy: "gene" });
            renderSnvClassChart(arr, { selector: "#graph_for_snv_class", groupBy: "gene" });
            renderIndianVariantClassChart(arr);
        }
    </script>
    <?php
    ns:
    $json_array = [];
    ?>


    <br><br>
    <!--panel for TCGA-->

    <div class="container-fluid">
        <ul class="list-group list-group-flush">
            <li class="list-group-item list-group-item-info">
                <h5 class="text-center">Variations from TCGA (Exome somatic specific)</h5>
            </li>
        </ul>
    </div><br>
    <div class="container">

        <?php
        if ($table == "Exome Somatic" && $tcga_es == 0) {
            if (strpos($_GET["name"] ?? '', 'Pathway Genes:') !== false) {
                echo "<br><h7 class='text-center'><p>No records found for this search term <a class='btn btn-md btn-info' role='button' data-toggle='tooltip' data-placement='right' title='" . $pathgene . "' ><b>" . $pathname . " pathway</b></a> from TCGA database</p></h7></div>";
            } else {
                echo "<br><h7 class='text-center'><p>No records found for this search term <mark>" . $display_name . "</mark> from TCGA data</p></h7></div>";
            }
        } elseif ($table == "Exome Somatic" && $tcga_es > 0) {
            $sqltable = "es_tcga";
            echo "
<h6 class='text-center'>";
            if (strpos($_GET["name"] ?? '', 'Pathway Genes:') !== false) {
                echo "<p>Search term <a class='btn btn-md btn-info' role='button' data-toggle='tooltip' data-placement='right' title='" . $pathgene . "' ><b>" . $pathname . " pathway</b></a> returned results from <mark>TCGA " . h($table) . " Variation</mark> section.</p>";
            } else {
                echo "<p>Search term <mark>" . $display_name . "</mark> returned results from <mark>TCGA " . h($table) . " Variation</mark> section.</p>";
            }
            echo "<br><br><mark style='background-color:#EAFAF1;'><b>BM-TCGA:</b> Buccal Mucosa;</mark> <mark style='background-color:#FBEEE6;'><b>OC-TCGA:</b> Oral Cavity;</mark> <mark style='background-color:#F4ECF7;'><b>OT-TCGA:</b> Oral Tongue</mark>
<br><br><b>NOTE:</b> Data from Head and Neck Squamous Cell carcinoma project of TCGA (HNSCC-TCGA)
</h6><br>
<table id='' class='display nowrap' cellspacing='0' width='100%'>
<thead class='thead-light'><tr><th style='border: 0.1px solid #ccc'>DBID</th><th style='border: 0.1px solid #ccc'>Gene name</th><th style='border: 0.1px solid #ccc'>Entrez Id</th><th style='border:0.1px solid #ccc'>Disease</th><th style='border: 0.1px solid #ccc'>Chrom</th><th style='border:0.1px solid #ccc'>Start</th><th style='border:0.1px solid #ccc'>End</th><th style='border:0.1px solid #ccc'>Genome change</th><th style='border: 0.1px solid #ccc'>UCSC Browser</th><th style='border:0.1px solid #ccc'>cDNA change</th><th style='border:0.1px solid #ccc'>Codon change</th><th style='border:0.1px solid #ccc'>Protein change</th><th style='border:0.1px solid #ccc'>Variant class</th><th style='border:0.1px solid #ccc'>Variant type</th><th style='border:0.1px solid #ccc'>Referrence Allele</th><th style='border:0.1px solid #ccc'>Tumor Allele</th><th style='border: 0.1px solid #ccc'>dbSNP ID</th><th style='border:0.1px solid #ccc'>Sample Id</th><th style='border:0.1px solid #ccc'>Annotation transcript</th><th style='border:0.1px solid #ccc'>Transcript strand</th><th style='border:0.1px solid #ccc'>Transcript exon</th><th style='border:0.1px solid #ccc'>Transcript position</th><th style='border:0.1px solid #ccc'>Reference</th></tr></thead><tbody>";
            f_tcga1();
            echo "</tbody></table></div>";
            echo "<br><br><br> <div class='container-fluid'>
 <ul class='list-group list-group-flush'>
    <li class='list-group-item list-group-item-info'><h5 class='text-center'>Graphical Representation of TCGA data</h5></li>
</ul>
</div>";
            if (!empty($json_array) && sizeof($json_array) > 0) {
                $gene_name = array_values(array_unique($json_array['gene']));

                        $structure_array = array();

                // One query for all genes (was one query per gene - N+1).
                $uprot = array();
                if (sizeof($gene_name) > 0) {
                    $ph = implode(',', array_fill(0, sizeof($gene_name), '?'));
                    $ust = $con->prepare("SELECT Row_Index, Hugo_Symbol, Accession_Id, Structure FROM uniprot_fixed WHERE Hugo_Symbol" . DB_CI . " IN ($ph)");
                    $ust->execute($gene_name);
                    while ($r = $ust->fetch(PDO::FETCH_ASSOC)) {
                        if (!isset($uprot[$r['Hugo_Symbol']])) { $uprot[$r['Hugo_Symbol']] = $r; }
                    }
                    $ust->closeCursor();
                }
                foreach ($gene_name as $g) {
                    if (isset($uprot[$g])) {
                        $results = $uprot[$g];
                        $structure_array['Row_Index'][] = $results['Row_Index'];
                        $structure_array['gene'][] = $results['Hugo_Symbol'];
                        $structure_array['Accession_Id'][] = $results['Accession_Id'];
                        $structure_array['Structure'][] = $results['Structure'];
                    }
                }
            }

            echo "<br><br>
<div class='container'>
<div class='d-flex flex-wrap align-items-start justify-content-center' id='disease_gene_color'></div>
        <br>
    <div class='row'>
      <div class='col'>  <div id='graph_for_disease_variant_class_coding'></div> </div>
      <div class='col' id='remove_this'>  <div id='graph_for_disease_variant_class_noncoding'></div> </div>
      <div class='col'>  <div id='graph_for_disease_variant_type'></div> </div>
      <div class='col'>  <div id='graph_for_disease_snv_class'></div> </div>
    </div>
  </div>
<br><br>
<div class='container'>
    <div class='tabs is-boxed is-fullwidth'>
      <ul id='disease_lollipop_genes_tab'>
      </ul>
    </div>
    <div class='container section' id='disease_lollipop_genes_content'>
    </div>
  </div>
 ";
        } else {
            echo "<br><h7 class='text-center'>Our database contains public data from TCGA Exome somatic variation resources. Whole Genome Sequence dataset from TCGA project will be available later once the project data is publicly accessible.</h7></div>";
        }

        ?>

        <script type="text/javascript">
            var dis = <?php print json_encode($json_array, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            if (dis != "") {
                var pfam_result_tcga = <?php print json_encode($structure_array, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
                prepareAndInitLollipop({
                    prefix: "disease",
                    data: dis,
                    pfam: pfam_result_tcga,
                    showDiseaseRings: true
                });
                renderCohortVariantClassChart(dis, {
                    selector: "#graph_for_disease_variant_class_coding",
                    region: "coding",
                    svgIdPrefix: "disease_variant_class"
                });
                var emptyTcga = renderCohortVariantClassChart(dis, {
                    selector: "#graph_for_disease_variant_class_noncoding",
                    region: "noncoding",
                    svgIdPrefix: "disease_variant_class_noncoding"
                });
                if (emptyTcga == "empty") {
                    $("#remove_this").remove();
                }
                renderVariantTypeChart(dis, {
                    selector: "#graph_for_disease_variant_type",
                    groupBy: "disease",
                    svgIdPrefix: "disease_variant_type"
                });
                renderSnvClassChart(dis, {
                    selector: "#graph_for_disease_snv_class",
                    groupBy: "disease"
                });
            }
        </script>
        <br><br>
        <?php $json_array = []; ?>

        <!--panel for Journal data-->

        <div class="container-fluid">
            <ul class="list-group list-group-flush">
                <li class="list-group-item list-group-item-info">
                    <h5 class="text-center">Variations from peer-reviewed papers</h5>
                </li>
            </ul>
        </div><br>
        <div class="container">

            <?php
            if ($table == "Exome Somatic" && $jr_es == 0) {
                echo "<br><p><h7 class='text-center'>No records found for this search term from peer-reviewed paper resources as of now. </h7></p></div>";
            } elseif ($table == "Exome Somatic" && $jr_es > 0) {
                $sqltable = "es_journal";
                echo "
<h6 class='text-center'>
<br><br><b>OSCC:</b> Oral Squamous Cell Carcinoma  <b>OTSCC:</b> Oral Tongue Squamous Cell Carcinoma
</h6><br>
<table id='' class='display nowrap' cellspacing='0' width='100%'>
<thead class='thead-light'><tr><th style='border: 0.1px solid #ccc'>DBID</th><th style='border: 0.1px solid #ccc'>Gene name</th><th style='border: 0.1px solid #ccc'>Entrez Id</th><th style='border:0.1px solid #ccc'>Disease</th><th style='border: 0.1px solid #ccc'>Chrom</th><th style='border:0.1px solid #ccc'>Start</th><th style='border:0.1px solid #ccc'>End</th><th style='border:0.1px solid #ccc'>Genome change</th><th style='border: 0.1px solid #ccc'>UCSC Browser</th><th style='border:0.1px solid #ccc'>cDNA change</th><th style='border:0.1px solid #ccc'>Codon change</th><th style='border:0.1px solid #ccc'>Protein change</th><th style='border:0.1px solid #ccc'>Variant class</th><th style='border:0.1px solid #ccc'>Variant type</th><th style='border:0.1px solid #ccc'>Referrence Allele</th><th style='border:0.1px solid #ccc'>Tumor Allele</th><th style='border: 0.1px solid #ccc'>dbSNP ID</th><th style='border:0.1px solid #ccc'>Sample Id</th><th style='border:0.1px solid #ccc'>Annotation transcript</th><th style='border:0.1px solid #ccc'>Transcript strand</th><th style='border:0.1px solid #ccc'>Transcript exon</th><th style='border:0.1px solid #ccc'>Transcript position</th><th style='border:0.1px solid #ccc'>Reference</th></tr></thead><tbody>";
                //<th style='border:0.1px solid #ccc'>Population</th></tr></thead><tbody>";
                f_esjr();
                echo "</tbody></table></div>";
                echo "<br><br><br> <div class='container-fluid'>
 <ul class='list-group list-group-flush'>
    <li class='list-group-item list-group-item-info'><h5 class='text-center'>Graphical Representation of peer-reviewed paper data</h5></li>
</ul>
</div>";
                if (!empty($json_array) && sizeof($json_array) > 0) {
                    $gene_name = array_values(array_unique($json_array['gene']));

                                $structure_array = array();

                    // One query for all genes (was one query per gene - N+1).
                    $uprot = array();
                    if (sizeof($gene_name) > 0) {
                        $ph = implode(',', array_fill(0, sizeof($gene_name), '?'));
                        $ust = $con->prepare("SELECT Row_Index, Hugo_Symbol, Accession_Id, Structure FROM uniprot_fixed WHERE Hugo_Symbol" . DB_CI . " IN ($ph)");
                        $ust->execute($gene_name);
                        while ($r = $ust->fetch(PDO::FETCH_ASSOC)) {
                            if (!isset($uprot[$r['Hugo_Symbol']])) { $uprot[$r['Hugo_Symbol']] = $r; }
                        }
                        $ust->closeCursor();
                    }
                    foreach ($gene_name as $g) {
                        if (isset($uprot[$g])) {
                            $results = $uprot[$g];
                            $structure_array['Row_Index'][] = $results['Row_Index'];
                            $structure_array['gene'][] = $results['Hugo_Symbol'];
                            $structure_array['Accession_Id'][] = $results['Accession_Id'];
                            $structure_array['Structure'][] = $results['Structure'];
                        }
                    }
                }

                echo "<br><br>
<div class='container'>
<div class='d-flex flex-wrap align-items-start justify-content-center' id='jr_gene_color'></div>
        <br>
    <div class='row'>
      <div class='col'>  <div id='graph_for_jr_variant_class_coding'></div> </div>
      <div class='col' id='remove_this'>  <div id='graph_for_jr_variant_class_noncoding'></div> </div>
      <div class='col'>  <div id='graph_for_jr_variant_type'></div> </div>
      <div class='col'>  <div id='graph_for_jr_snv_class'></div> </div>
    </div>
  </div>
<br><br>
<div class='container'>
    <div class='tabs is-boxed is-fullwidth'>
      <ul id='jr_lollipop_genes_tab'>
      </ul>
    </div>
    <div class='container section' id='jr_lollipop_genes_content'>
    </div>
  </div>
 ";
            } else {
                echo "<br><h7 class='text-center'> No Whole Genome Sequence dataset is available from peer-reviewed paper resources as of now.</h7></div>";
            }
            ?>
            <script type="text/javascript">
                var disjr = <?php print json_encode($json_array, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
                if (disjr != "") {
                    var pfam_result_jr = <?php print json_encode($structure_array, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
                    prepareAndInitLollipop({
                        prefix: "jr",
                        data: disjr,
                        pfam: pfam_result_jr,
                        showDiseaseRings: true
                    });
                    renderCohortVariantClassChart(disjr, {
                        selector: "#graph_for_jr_variant_class_coding",
                        region: "coding",
                        svgIdPrefix: "jr_variant_class"
                    });
                    var emptyJr = renderCohortVariantClassChart(disjr, {
                        selector: "#graph_for_jr_variant_class_noncoding",
                        region: "noncoding",
                        svgIdPrefix: "jr_variant_class_noncoding"
                    });
                    if (emptyJr == "empty") {
                        $("#remove_this").remove();
                    }
                    renderVariantTypeChart(disjr, {
                        selector: "#graph_for_jr_variant_type",
                        groupBy: "disease",
                        svgIdPrefix: "jr_variant_type"
                    });
                    renderSnvClassChart(disjr, {
                        selector: "#graph_for_jr_snv_class",
                        groupBy: "disease"
                    });
                }
            </script>
            <?php //print json_encode($json_array); ?>


            <?php
            function ef_som()
            {
                $sqltable = "exome_somatic";
                global $es1, $query_params, $search, $other, $chr, $start, $end, $servername, $username, $password, $dbname, $con, $config, $json_array;
                //$con=mysqli_connect($servername,$username,$password,$dbname);
                $result = db_query($con, $es1, $query_params);
                while ($row = db_fetch_array($result)) {

                    $json_array["esm_id"][] = $row["esm_id"];
                    $json_array["gene"][] = $row["gene"];
                    $json_array["entrez_gene_id"][] = $row["entrez_gene_id"];
                    $json_array["ncbi_build"][] = $row["ncbi_build"];
                    $json_array["chrom"][] = $row["chrom"];
                    $json_array["start"][] = $row["start"];
                    $json_array["end"][] = $row["end"];
                    $json_array["variant_class"][] = $row["variant_class"];
                    $json_array["variant_type"][] = $row["variant_type"];
                    $json_array["ref_allele"][] = $row["ref_allele"];
                    $json_array["tumor_seq_allele2"][] = $row["tumor_seq_allele2"];
                    $json_array["dbsnp_rs"][] = $row["dbsnp_rs"];
                    // $json_array["tumor_sample_barcode"][] = $row["tumor_sample_barcode"];
                    //$json_array["validation_status"][]=$row["validation_status"];
//$json_array["validation_method"][]=$row["validation_method"];
                    $json_array["genome_change"][] = $row["genome_change"];
                    $json_array["annotation_transcript"][] = $row["annotation_transcript"];
                    $json_array["cDNA_change"][] = $row["cDNA_change"];
                    $json_array["codon_change"][] = $row["codon_change"];
                    $json_array["protein_change"][] = $row["protein_change"];
                    $json_array["disease"][] = $row["disease"];
                    //$json_array["reference_url"][]=$row["reference_url"];
//$json_array["reference"][]=$row["reference"];
//$json_array["remarks"][]=$row["remarks"];

                    $ucsc_url = "https://genome.ucsc.edu/cgi-bin/hgTracks?db=hg19&lastVirtModeType=default&lastVirtModeExtraState=&virtModeType=default&virtMode=0&nonVirtPosition=&position=" . $row['chrom'] . "%3A" . $row['start'] . "-" . $row['end'] . "&hgsid=783385835_z0061mD0u0xo6HFQCdLHaeOZp9UA";

                    echo "<tr>";
                    echo "<td style='border:0.1px solid #ccc;' >esm" . h($row['esm_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['gene']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='https://www.ncbi.nlm.nih.gov/gene/" . h($row['entrez_gene_id']) . "'>" . htmlspecialchars($row['entrez_gene_id']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['disease']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['chrom']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['start']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['end']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['genome_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='$ucsc_url'>" . htmlspecialchars($row['chrom'] . ':' . h($row['start']) . '-' . $row['end']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['cDNA_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['codon_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['protein_change']) . "</td>";
                    if ($row['variant_class'] == 'Silent') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='green'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Missense_Mutation' || $row['variant_class'] == 'In_Frame_Del' || $row['variant_class'] == 'In_Frame_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='gold'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Nonsense_Mutation' || $row['variant_class'] == 'Nonstop_Mutation' || $row['variant_class'] == 'Splice_Site' || $row['variant_class'] == 'Frame_Shift_Del' || $row['variant_class'] == 'Frame_Shift_Ins' || $row['variant_class'] == 'Start_Codon_Del' || $row['variant_class'] == 'Start_Codon_Ins' || $row['variant_class'] == 'Start_Codon_SNP' || $row['variant_class'] == 'Translation_Start_Site' || $row['variant_class'] == 'Stop_Codon_Del' || $row['variant_class'] == 'Stop_Codon_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='red'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/UTR/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/Flank/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'De_novo_Start_InFrame' || $row['variant_class'] == 'De_novo_Start_OutOfFrame' || $row['variant_class'] == 'IGR' || $row['variant_class'] == 'Intron' || $row['variant_class'] == 'ncRNA') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }

                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['variant_type']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['ref_allele']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_seq_allele2']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['dbsnp_rs']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['sample_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['annotation_transcript']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_strand']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_exon']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_position']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='" . h($row['reference_url']) . "'>" . htmlspecialchars($row['reference']) . "</a></td>";
                    //echo "<td style='border:0.1px solid #ccc;' >" . h($row['remarks']) . "</td>";
                    echo "</tr>";

                }
                db_free_result($result);
            }
            function ef_germ()
            {
                $sqltable = "exome_germline";
                global $eg1, $query_params, $search, $other, $chr, $start, $end, $servername, $username, $password, $dbname, $con, $config, $json_array;
                //$con=mysqli_connect($servername,$username,$password,$dbname);
                $result = db_query($con, $eg1, $query_params);
                while ($row = db_fetch_array($result)) {

                    $json_array["egm_id"][] = $row["egm_id"];
                    $json_array["gene"][] = $row["gene"];
                    $json_array["entrez_gene_id"][] = $row["entrez_gene_id"];
                    $json_array["ncbi_build"][] = $row["ncbi_build"];
                    $json_array["chrom"][] = $row["chrom"];
                    $json_array["start"][] = $row["start"];
                    $json_array["end"][] = $row["end"];
                    $json_array["variant_class"][] = $row["variant_class"];
                    $json_array["variant_type"][] = $row["variant_type"];
                    $json_array["ref_allele"][] = $row["ref_allele"];
                    $json_array["tumor_seq_allele2"][] = $row["tumor_seq_allele2"];
                    $json_array["dbsnp_rs"][] = $row["dbsnp_rs"];
                    $json_array["tumor_sample_barcode"][] = $row["tumor_sample_barcode"];
                    //$json_array["validation_status"][]=$row["validation_status"];
//$json_array["validation_method"][]=$row["validation_method"];
                    $json_array["genome_change"][] = $row["genome_change"];
                    $json_array["annotation_transcript"][] = $row["annotation_transcript"];
                    $json_array["cDNA_change"][] = $row["cDNA_change"];
                    $json_array["codon_change"][] = $row["codon_change"];
                    $json_array["protein_change"][] = $row["protein_change"];
                    $json_array["disease"][] = $row["disease"];
                    //$json_array["reference_url"][]=$row["reference_url"];
//$json_array["reference"][]=$row["reference"];
//$json_array["remarks"][]=$row["remarks"];


                    $ucsc_url = "https://genome.ucsc.edu/cgi-bin/hgTracks?db=hg19&lastVirtModeType=default&lastVirtModeExtraState=&virtModeType=default&virtMode=0&nonVirtPosition=&position=" . $row['chrom'] . "%3A" . $row['start'] . "-" . $row['end'] . "&hgsid=783385835_z0061mD0u0xo6HFQCdLHaeOZp9UA";

                    echo "<tr>";
                    echo "<td style='border:0.1px solid #ccc;' >egm" . h($row['egm_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['gene']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='https://www.ncbi.nlm.nih.gov/gene/" . h($row['entrez_gene_id']) . "'>" . htmlspecialchars($row['entrez_gene_id']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['disease']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['chrom']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['start']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['end']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['genome_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='$ucsc_url'>" . htmlspecialchars($row['chrom'] . ':' . h($row['start']) . '-' . $row['end']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['cDNA_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['codon_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['protein_change']) . "</td>";
                    if ($row['variant_class'] == 'Silent') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='green'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Missense_Mutation' || $row['variant_class'] == 'In_Frame_Del' || $row['variant_class'] == 'In_Frame_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='gold'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Nonsense_Mutation' || $row['variant_class'] == 'Nonstop_Mutation' || $row['variant_class'] == 'Splice_Site' || $row['variant_class'] == 'Frame_Shift_Del' || $row['variant_class'] == 'Frame_Shift_Ins' || $row['variant_class'] == 'Start_Codon_Del' || $row['variant_class'] == 'Start_Codon_Ins' || $row['variant_class'] == 'Start_Codon_SNP' || $row['variant_class'] == 'Translation_Start_Site' || $row['variant_class'] == 'Stop_Codon_Del' || $row['variant_class'] == 'Stop_Codon_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='red'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/UTR/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/Flank/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'De_novo_Start_InFrame' || $row['variant_class'] == 'De_novo_Start_OutOfFrame' || $row['variant_class'] == 'IGR' || $row['variant_class'] == 'Intron' || $row['variant_class'] == 'ncRNA') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }

                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['variant_type']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['ref_allele']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_seq_allele2']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['dbsnp_rs']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['sample_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['annotation_transcript']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_strand']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_exon']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_position']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='" . h($row['reference_url']) . "'>" . htmlspecialchars($row['reference']) . "</a></td>";
                    //echo "<td style='border:0.1px solid #ccc;' >" . h($row['remarks']) . "</td>";
                    echo "</tr>";

                }
                db_free_result($result);
            }
            /*
            function tf_som()
            {
            $sqltable="targeted_somatic";
            global $ts1, $search, $other, $chr, $start, $end, $servername,$username, $password, $dbname, $con,$config,$json_array;
            //$con=mysqli_connect($servername,$username,$password,$dbname);
            $result = db_query($con, $ts1);
            while($row = db_fetch_array($result))
            {

            $json_array["tsm_id"][]=$row["tsm_id"];
            $json_array["gene"][]=$row["gene"];
            $json_array["entrez_gene_id"][]=$row["entrez_gene_id"];
            $json_array["ncbi_build"][]=$row["ncbi_build"];
            $json_array["chrom"][]=$row["chrom"];
            $json_array["start"][]=$row["start"];
            $json_array["end"][]=$row["end"];
            $json_array["variant_class"][]=$row["variant_class"];
            $json_array["variant_type"][]=$row["variant_type"];
            $json_array["ref_allele"][]=$row["ref_allele"];
            $json_array["tumor_seq_allele2"][]=$row["tumor_seq_allele2"];
            $json_array["dbsnp_rs"][]=$row["dbsnp_rs"];
            $json_array["tumor_sample_barcode"][]=$row["tumor_sample_barcode"];
            //$json_array["validation_status"][]=$row["validation_status"];
            //$json_array["validation_method"][]=$row["validation_method"];
            $json_array["genome_change"][]=$row["genome_change"];
            $json_array["annotation_transcript"][]=$row["annotation_transcript"];
            $json_array["cDNA_change"][]=$row["cDNA_change"];
            $json_array["codon_change"][]=$row["codon_change"];
            $json_array["protein_change"][]=$row["protein_change"];
            $json_array["disease"][]=$row["disease"];
            //$json_array["reference_url"][]=$row["reference_url"];
            //$json_array["reference"][]=$row["reference"];
            //$json_array["remarks"][]=$row["remarks"];

            $ucsc_url="https://genome.ucsc.edu/cgi-bin/hgTracks?db=hg19&lastVirtModeType=default&lastVirtModeExtraState=&virtModeType=default&virtMode=0&nonVirtPosition=&position=".$row['chrom']."%3A".$row['start']."-".$row['end']."&hgsid=783385835_z0061mD0u0xo6HFQCdLHaeOZp9UA";

            echo "<tr>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['tsm_id']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['gene']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='https://www.ncbi.nlm.nih.gov/gene/".h($row['entrez_gene_id'])."'>" . htmlspecialchars($row['entrez_gene_id']) . "</a></td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['disease']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['chrom']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['start']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['end']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['genome_change']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='$ucsc_url'>" . htmlspecialchars($row['chrom'].':'.h($row['start']).'-'.$row['end']) . "</a></td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['cDNA_change']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['codon_change']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['protein_change']) . "</td>";
            if($row['variant_class']=='Silent'){
            echo "<td style='border:0.1px solid #ccc;' ><font color='green'>" . h($row['variant_class']) . "</font></td>";}
            if($row['variant_class']=='Missense_Mutation'||$row['variant_class']=='In_Frame_Del'||$row['variant_class']=='In_Frame_Ins'){
            echo "<td style='border:0.1px solid #ccc;' ><font color='gold'>" . h($row['variant_class']) . "</font></td>";}
            if($row['variant_class']=='Nonsense_Mutation'||$row['variant_class']=='Nonstop_Mutation'||$row['variant_class']=='Splice_Site'||$row['variant_class']=='Frame_Shift_Del'||$row['variant_class']=='Frame_Shift_Ins'||$row['variant_class']=='Start_Codon_Del'||$row['variant_class']=='Start_Codon_Ins'||$row['variant_class']=='Start_Codon_SNP'||$row['variant_class']=='Translation_Start_Site'|| $row['variant_class']=='Stop_Codon_Del'||$row['variant_class']=='Stop_Codon_Ins'){
            echo "<td style='border:0.1px solid #ccc;' ><font color='red'>" . h($row['variant_class']) . "</font></td>";}
            if (preg_match('/UTR/',$row['variant_class']))
            {echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";}
            if (preg_match('/Flank/',$row['variant_class']))
            {echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";}
            if($row['variant_class']=='De_novo_Start_InFrame'||$row['variant_class']=='De_novo_Start_OutOfFrame'||$row['variant_class']=='IGR'||$row['variant_class']=='Intron'||$row['variant_class']=='ncRNA'){echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";}

            echo "<td style='border:0.1px solid #ccc;' >" . h($row['variant_type']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['ref_allele']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_seq_allele2']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['dbsnp_rs']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['sample_id']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['annotation_transcript']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_strand']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_exon']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_position']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='".h($row['reference_url'])."'>" . htmlspecialchars($row['reference']) . "</a></td>";
            //echo "<td style='border:0.1px solid #ccc;' >" . h($row['remarks']) . "</td>";
            echo "</tr>";

            }
            db_free_result($result);
            }

            function tf_germ()
            {
            $sqltable="targeted_germline";
            global $tg1, $search, $other, $chr, $start, $end, $sqltable,$servername,$username, $password, $dbname, $con, $config,$json_array;
            //$con=mysqli_connect($servername,$username,$password,$dbname);
            $result = db_query($con, $tg1);
            while($row = db_fetch_array($result))
            {

            $json_array["tgm_id"][]=$row["tgm_id"];
            $json_array["gene"][]=$row["gene"];
            $json_array["entrez_gene_id"][]=$row["entrez_gene_id"];
            $json_array["ncbi_build"][]=$row["ncbi_build"];
            $json_array["chrom"][]=$row["chrom"];
            $json_array["start"][]=$row["start"];
            $json_array["end"][]=$row["end"];
            $json_array["variant_class"][]=$row["variant_class"];
            $json_array["variant_type"][]=$row["variant_type"];
            $json_array["ref_allele"][]=$row["ref_allele"];
            $json_array["tumor_seq_allele2"][]=$row["tumor_seq_allele2"];
            $json_array["dbsnp_rs"][]=$row["dbsnp_rs"];
            $json_array["tumor_sample_barcode"][]=$row["tumor_sample_barcode"];
            //$json_array["validation_status"][]=$row["validation_status"];
            //$json_array["validation_method"][]=$row["validation_method"];
            $json_array["genome_change"][]=$row["genome_change"];
            $json_array["annotation_transcript"][]=$row["annotation_transcript"];
            $json_array["cDNA_change"][]=$row["cDNA_change"];
            $json_array["codon_change"][]=$row["codon_change"];
            $json_array["protein_change"][]=$row["protein_change"];
            $json_array["disease"][]=$row["disease"];
            //$json_array["reference_url"][]=$row["reference_url"];
            //$json_array["reference"][]=$row["reference"];
            //$json_array["remarks"][]=$row["remarks"];

            $ucsc_url="https://genome.ucsc.edu/cgi-bin/hgTracks?db=hg19&lastVirtModeType=default&lastVirtModeExtraState=&virtModeType=default&virtMode=0&nonVirtPosition=&position=".$row['chrom']."%3A".$row['start']."-".$row['end']."&hgsid=783385835_z0061mD0u0xo6HFQCdLHaeOZp9UA";

            echo "<tr>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['tgm_id']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['gene']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='https://www.ncbi.nlm.nih.gov/gene/".h($row['entrez_gene_id'])."'>" . htmlspecialchars($row['entrez_gene_id']) . "</a></td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['disease']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['chrom']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['start']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['end']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['genome_change']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='$ucsc_url'>" . htmlspecialchars($row['chrom'].':'.h($row['start']).'-'.$row['end']) . "</a></td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['cDNA_change']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['codon_change']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['protein_change']) . "</td>";
            if($row['variant_class']=='Silent'){
            echo "<td style='border:0.1px solid #ccc;' ><font color='green'>" . h($row['variant_class']) . "</font></td>";}
            if($row['variant_class']=='Missense_Mutation'||$row['variant_class']=='In_Frame_Del'||$row['variant_class']=='In_Frame_Ins'){
            echo "<td style='border:0.1px solid #ccc;' ><font color='gold'>" . h($row['variant_class']) . "</font></td>";}
            if($row['variant_class']=='Nonsense_Mutation'||$row['variant_class']=='Nonstop_Mutation'||$row['variant_class']=='Splice_Site'||$row['variant_class']=='Frame_Shift_Del'||$row['variant_class']=='Frame_Shift_Ins'||$row['variant_class']=='Start_Codon_Del'||$row['variant_class']=='Start_Codon_Ins'||$row['variant_class']=='Start_Codon_SNP'||$row['variant_class']=='Stop_Codon_Del'||$row['variant_class']=='Stop_Codon_Ins'){
            echo "<td style='border:0.1px solid #ccc;' ><font color='red'>" . h($row['variant_class']) . "</font></td>";}
            if (preg_match('/UTR/',$row['variant_class']))
            {echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";}
            if (preg_match('/Flank/',$row['variant_class']))
            {echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";}
            if($row['variant_class']=='De_novo_Start_InFrame'||$row['variant_class']=='De_novo_Start_OutOfFrame'||$row['variant_class']=='IGR'||$row['variant_class']=='Intron'||$row['variant_class']=='ncRNA'){echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";}

            echo "<td style='border:0.1px solid #ccc;' >" . h($row['variant_type']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['ref_allele']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_seq_allele2']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['dbsnp_rs']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['sample_id']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['annotation_transcript']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_strand']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_exon']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_position']) . "</td>";
            echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='".h($row['reference_url'])."'>" . htmlspecialchars($row['reference']) . "</a></td>";
            //echo "<td style='border:0.1px solid #ccc;' >" . h($row['remarks']) . "</td>";
            echo "</tr>";

            }
            db_free_result($result);
            }*/
            function wf_som()
            {
                $sqltable = "wg_somatic";
                global $ws1, $query_params, $search, $other, $chr, $start, $end, $sqltable, $servername, $username, $password, $dbname, $con, $config, $json_array;
                //$con=mysqli_connect($servername,$username,$password,$dbname);
                if (empty($ws1)) { return; }
                $result = db_query($con, $ws1, $query_params);
                while ($row = db_fetch_array($result)) {
                    $json_array["wsm_id"][] = $row["wsm_id"];
                    $json_array["gene"][] = $row["gene"];
                    $json_array["entrez_gene_id"][] = $row["entrez_gene_id"];
                    $json_array["ncbi_build"][] = $row["ncbi_build"];
                    $json_array["chrom"][] = $row["chrom"];
                    $json_array["start"][] = $row["start"];
                    $json_array["end"][] = $row["end"];
                    $json_array["variant_class"][] = $row["variant_class"];
                    $json_array["variant_type"][] = $row["variant_type"];
                    $json_array["ref_allele"][] = $row["ref_allele"];
                    $json_array["tumor_seq_allele2"][] = $row["tumor_seq_allele2"];
                    $json_array["dbsnp_rs"][] = $row["dbsnp_rs"];
                    $json_array["tumor_sample_barcode"][] = $row["tumor_sample_barcode"];
                    //$json_array["validation_status"][]=$row["validation_status"];
//$json_array["validation_method"][]=$row["validation_method"];
                    $json_array["genome_change"][] = $row["genome_change"];
                    $json_array["annotation_transcript"][] = $row["annotation_transcript"];
                    $json_array["cDNA_change"][] = $row["cDNA_change"];
                    $json_array["codon_change"][] = $row["codon_change"];
                    $json_array["protein_change"][] = $row["protein_change"];
                    $json_array["disease"][] = $row["disease"];
                    //$json_array["reference_url"][]=$row["reference_url"];
//$json_array["reference"][]=$row["reference"];
//$json_array["remarks"][]=trim($row["remarks"]);

                    $ucsc_url = "https://genome.ucsc.edu/cgi-bin/hgTracks?db=hg19&lastVirtModeType=default&lastVirtModeExtraState=&virtModeType=default&virtMode=0&nonVirtPosition=&position=" . $row['chrom'] . "%3A" . $row['start'] . "-" . $row['end'] . "&hgsid=783385835_z0061mD0u0xo6HFQCdLHaeOZp9UA";
                    echo "<tr>";
                    echo "<td style='border:0.1px solid #ccc;' >wsm" . h($row['wsm_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['gene']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='https://www.ncbi.nlm.nih.gov/gene/" . h($row['entrez_gene_id']) . "'>" . htmlspecialchars($row['entrez_gene_id']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['disease']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['chrom']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['start']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['end']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['genome_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='$ucsc_url'>" . htmlspecialchars($row['chrom'] . ':' . h($row['start']) . '-' . $row['end']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['cDNA_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['codon_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['protein_change']) . "</td>";
                    if ($row['variant_class'] == 'Silent') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='green'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Missense_Mutation' || $row['variant_class'] == 'In_Frame_Del' || $row['variant_class'] == 'In_Frame_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='gold'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Nonsense_Mutation' || $row['variant_class'] == 'Nonstop_Mutation' || $row['variant_class'] == 'Splice_Site' || $row['variant_class'] == 'Frame_Shift_Del' || $row['variant_class'] == 'Frame_Shift_Ins' || $row['variant_class'] == 'Start_Codon_Del' || $row['variant_class'] == 'Start_Codon_Ins' || $row['variant_class'] == 'Start_Codon_SNP' || $row['variant_class'] == 'Stop_Codon_Del' || $row['variant_class'] == 'Stop_Codon_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='red'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/UTR/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/Flank/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'De_novo_Start_InFrame' || $row['variant_class'] == 'De_novo_Start_OutOfFrame' || $row['variant_class'] == 'IGR' || $row['variant_class'] == 'Intron' || $row['variant_class'] == 'ncRNA') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }

                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['variant_type']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['ref_allele']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_seq_allele2']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['dbsnp_rs']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['sample_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['annotation_transcript']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_strand']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_exon']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_position']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='" . h($row['reference_url']) . "'>" . htmlspecialchars($row['reference']) . "</a></td>";
                    //echo "<td style='border:0.1px solid #ccc;' >" . h($row['remarks']) . "</td>";
                    echo "</tr>";

                }
                db_free_result($result);
            }

            function wf_germ()
            {
                $sqltable = "wg_germline";
                global $wg1, $query_params, $search, $other, $chr, $start, $end, $sqltable, $servername, $username, $password, $dbname, $con, $config, $json_array;
                //$con=mysqli_connect($servername,$username,$password,$dbname);
                $result = db_query($con, $wg1, $query_params);
                while ($row = db_fetch_array($result)) {

                    $json_array["wgm_id"][] = $row["wgm_id"];
                    $json_array["gene"][] = $row["gene"];
                    $json_array["entrez_gene_id"][] = $row["entrez_gene_id"];
                    $json_array["ncbi_build"][] = $row["ncbi_build"];
                    $json_array["chrom"][] = $row["chrom"];
                    $json_array["start"][] = $row["start"];
                    $json_array["end"][] = $row["end"];
                    $json_array["variant_class"][] = $row["variant_class"];
                    $json_array["variant_type"][] = $row["variant_type"];
                    $json_array["ref_allele"][] = $row["ref_allele"];
                    $json_array["tumor_seq_allele2"][] = $row["tumor_seq_allele2"];
                    $json_array["dbsnp_rs"][] = $row["dbsnp_rs"];
                    $json_array["tumor_sample_barcode"][] = $row["tumor_sample_barcode"];
                    //$json_array["validation_status"][]=$row["validation_status"];
//$json_array["validation_method"][]=$row["validation_method"];
                    $json_array["genome_change"][] = $row["genome_change"];
                    $json_array["annotation_transcript"][] = $row["annotation_transcript"];
                    $json_array["cDNA_change"][] = $row["cDNA_change"];
                    $json_array["codon_change"][] = $row["codon_change"];
                    $json_array["protein_change"][] = $row["protein_change"];
                    $json_array["disease"][] = $row["disease"];
                    //$json_array["reference_url"][]=$row["reference_url"];
//$json_array["reference"][]=$row["reference"];
//$json_array["remarks"][]=$row["remarks"];

                    $ucsc_url = "https://genome.ucsc.edu/cgi-bin/hgTracks?db=hg19&lastVirtModeType=default&lastVirtModeExtraState=&virtModeType=default&virtMode=0&nonVirtPosition=&position=" . $row['chrom'] . "%3A" . $row['start'] . "-" . $row['end'] . "&hgsid=783385835_z0061mD0u0xo6HFQCdLHaeOZp9UA";

                    echo "<tr>";
                    echo "<td style='border:0.1px solid #ccc;' >wgm" . h($row['wgm_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['gene']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='https://www.ncbi.nlm.nih.gov/gene/" . h($row['entrez_gene_id']) . "'>" . htmlspecialchars($row['entrez_gene_id']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['disease']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['chrom']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['start']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['end']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['genome_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='$ucsc_url'>" . htmlspecialchars($row['chrom'] . ':' . h($row['start']) . '-' . $row['end']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['cDNA_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['codon_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['protein_change']) . "</td>";
                    if ($row['variant_class'] == 'Silent') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='green'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Missense_Mutation' || $row['variant_class'] == 'In_Frame_Del' || $row['variant_class'] == 'In_Frame_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='gold'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Nonsense_Mutation' || $row['variant_class'] == 'Nonstop_Mutation' || $row['variant_class'] == 'Splice_Site' || $row['variant_class'] == 'Frame_Shift_Del' || $row['variant_class'] == 'Frame_Shift_Ins' || $row['variant_class'] == 'Start_Codon_Del' || $row['variant_class'] == 'Start_Codon_Ins' || $row['variant_class'] == 'Start_Codon_SNP' || $row['variant_class'] == 'Stop_Codon_Del' || $row['variant_class'] == 'Stop_Codon_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='red'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/UTR/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/Flank/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'De_novo_Start_InFrame' || $row['variant_class'] == 'De_novo_Start_OutOfFrame' || $row['variant_class'] == 'IGR' || $row['variant_class'] == 'Intron' || $row['variant_class'] == 'ncRNA') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }

                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['variant_type']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['ref_allele']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_seq_allele2']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['dbsnp_rs']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['sample_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['annotation_transcript']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_strand']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_exon']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_position']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='" . h($row['reference_url']) . "'>" . htmlspecialchars($row['reference']) . "</a></td>";
                    //echo "<td style='border:0.1px solid #ccc;' >" . h($row['remarks']) . "</td>";
                    echo "</tr>";

                }
                db_free_result($result);
            }


            function f_tcga()
            {
                $sqltable = "es_tcga";
                global $tcga1, $query_params, $search, $other, $chr, $start, $end, $sqltable, $servername, $username, $password, $dbname, $con, $config, $json_array;
                $result = db_query($con, $tcga1, $query_params);
                while ($row = db_fetch_array($result)) {
                    $json_array["tcga_id"][] = $row["tcga_id"];
                    $json_array["gene"][] = $row["gene"];
                    $json_array["entrez_gene_id"][] = $row["entrez_gene_id"];
                    $json_array["ncbi_build"][] = $row["ncbi_build"];
                    $json_array["chrom"][] = $row["chrom"];
                    $json_array["start"][] = $row["start"];
                    $json_array["end"][] = $row["end"];
                    $json_array["variant_class"][] = $row["variant_class"];
                    $json_array["variant_type"][] = $row["variant_type"];
                    $json_array["ref_allele"][] = $row["ref_allele"];
                    $json_array["tumor_seq_allele2"][] = $row["tumor_seq_allele2"];
                    $json_array["dbsnp_rs"][] = $row["dbsnp_rs"];
                    $json_array["tumor_sample_barcode"][] = $row["tumor_sample_barcode"];
                    $json_array["genome_change"][] = $row["genome_change"];
                    $json_array["annotation_transcript"][] = $row["annotation_transcript"];
                    $json_array["transcript_exon"][] = $row["transcript_exon"];
                    $json_array["cDNA_change"][] = $row["cDNA_change"];
                    $json_array["codon_change"][] = $row["codon_change"];
                    $json_array["protein_change"][] = $row["protein_change"];
                    $json_array["disease"][] = $row["disease"];
                    //$json_array["reference_url"][]=$row["reference_url"];
//$json_array["reference"][]=$row["reference"];

                    if ($row["disease"] == "BM-TCGA") {
                        echo "<tr style='background-color:#EAFAF1;'>";
                    } elseif ($row["disease"] == "OT-TCGA") {
                        echo "<tr style='background-color:#F4ECF7;'>";
                    } elseif ($row["disease"] == "OC-TCGA") {
                        echo "<tr style='background-color:#FBEEE6;'>";
                    } else {
                        echo "<tr>";
                    }

                    echo "<td style='border:0.1px solid #ccc;' >tcga" . h($row['tcga_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['gene']) . "</td>";
                    //echo "<td style='border:0.1px solid #ccc;' >" . h($row['entrez_gene_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='https://www.ncbi.nlm.nih.gov/gene/" . h($row['entrez_gene_id']) . "'>" . htmlspecialchars($row['entrez_gene_id']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['ncbi_build']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['chrom']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['start']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['end']) . "</td>";
                    if ($row['variant_class'] == 'Silent' || $row['variant_class'] == 'Intron' || $row['variant_class'] == 'IGR') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='green'>" . h($row['variant_class']) . "</font></td>";
                    } else {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='red'>" . h($row['variant_class']) . "</font></td>";
                    }
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['variant_type']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['ref_allele']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_seq_allele2']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['dbsnp_rs']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_sample_barcode']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['genome_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['annotation_transcript']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_strand']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_exon']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_position']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['cDNA_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['codon_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['protein_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['disease']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='" . h($row['reference_url']) . "'>" . htmlspecialchars($row['reference']) . "</a></td>";
                    echo "</tr>";
                }
                db_free_result($result);
            }


            function f_tcga1()
            {
                $sqltable = "es_tcga";
                global $tcga1, $query_params, $search, $other, $chr, $start, $end, $sqltable, $servername, $username, $password, $dbname, $con, $config, $json_array;
                $result = db_query($con, $tcga1, $query_params);
                while ($row = db_fetch_array($result)) {
                    $json_array["tcga_id"][] = $row["tcga_id"];
                    $json_array["gene"][] = $row["gene"];
                    $json_array["entrez_gene_id"][] = $row["entrez_gene_id"];
                    $json_array["ncbi_build"][] = $row["ncbi_build"];
                    $json_array["chrom"][] = $row["chrom"];
                    $json_array["start"][] = $row["start"];
                    $json_array["end"][] = $row["end"];
                    $json_array["variant_class"][] = $row["variant_class"];
                    $json_array["variant_type"][] = $row["variant_type"];
                    $json_array["ref_allele"][] = $row["ref_allele"];
                    $json_array["tumor_seq_allele2"][] = $row["tumor_seq_allele2"];
                    $json_array["dbsnp_rs"][] = $row["dbsnp_rs"];
                    $json_array["tumor_sample_barcode"][] = $row["tumor_sample_barcode"];
                    $json_array["genome_change"][] = $row["genome_change"];
                    $json_array["annotation_transcript"][] = $row["annotation_transcript"];
                    $json_array["transcript_exon"][] = $row["transcript_exon"];
                    $json_array["cDNA_change"][] = $row["cDNA_change"];
                    $json_array["codon_change"][] = $row["codon_change"];
                    $json_array["protein_change"][] = $row["protein_change"];
                    $json_array["disease"][] = $row["disease"];
                    //$json_array["reference_url"][]=$row["reference_url"];
//$json_array["reference"][]=$row["reference"];


                    if ($row["disease"] == "BM-TCGA") {
                        echo "<tr style='background-color:#EAFAF1;'>";
                    } elseif ($row["disease"] == "OT-TCGA") {
                        echo "<tr style='background-color:#F4ECF7;'>";
                    } elseif ($row["disease"] == "OC-TCGA") {
                        echo "<tr style='background-color:#FBEEE6;'>";
                    } else {
                        echo "<tr>";
                    }
                    $ucsc_url = "https://genome.ucsc.edu/cgi-bin/hgTracks?db=hg19&lastVirtModeType=default&lastVirtModeExtraState=&virtModeType=default&virtMode=0&nonVirtPosition=&position=" . $row['chrom'] . "%3A" . $row['start'] . "-" . $row['end'] . "&hgsid=783385835_z0061mD0u0xo6HFQCdLHaeOZp9UA";

                    echo "<td style='border:0.1px solid #ccc;' >tcga" . h($row['tcga_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['gene']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='https://www.ncbi.nlm.nih.gov/gene/" . h($row['entrez_gene_id']) . "'>" . htmlspecialchars($row['entrez_gene_id']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['disease']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['chrom']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['start']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['end']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['genome_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='$ucsc_url'>" . htmlspecialchars($row['chrom'] . ':' . h($row['start']) . '-' . $row['end']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['cDNA_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['codon_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['protein_change']) . "</td>";

                    if ($row['variant_class'] == 'Silent') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='green'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Missense_Mutation' || $row['variant_class'] == 'In_Frame_Del' || $row['variant_class'] == 'In_Frame_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='gold'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Nonsense_Mutation' || $row['variant_class'] == 'Nonstop_Mutation' || $row['variant_class'] == 'Splice_Site' || $row['variant_class'] == 'Frame_Shift_Del' || $row['variant_class'] == 'Frame_Shift_Ins' || $row['variant_class'] == 'Start_Codon_Del' || $row['variant_class'] == 'Start_Codon_Ins' || $row['variant_class'] == 'Start_Codon_SNP' || $row['variant_class'] == 'Translation_Start_Site' || $row['variant_class'] == 'Stop_Codon_Del' || $row['variant_class'] == 'Stop_Codon_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='red'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/UTR/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/Flank/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'De_novo_Start_InFrame' || $row['variant_class'] == 'De_novo_Start_OutOfFrame' || $row['variant_class'] == 'IGR' || $row['variant_class'] == 'Intron' || $row['variant_class'] == 'ncRNA') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }

                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['variant_type']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['ref_allele']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_seq_allele2']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['dbsnp_rs']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_sample_barcode']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['annotation_transcript']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_strand']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_exon']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_position']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='" . h($row['reference_url']) . "'>" . htmlspecialchars($row['reference']) . "</a></td>";
                    echo "</tr>";
                }
                db_free_result($result);
            }


            function f_esjr()
            {
                $sqltable = "es_journal";
                global $esj1, $query_params, $search, $other, $chr, $start, $end, $sqltable, $servername, $username, $password, $dbname, $con, $config, $json_array;

                $result = db_query($con, $esj1, $query_params);
                while ($row = db_fetch_array($result)) {
                    $json_array["esj_id"][] = $row["esj_id"];
                    $json_array["gene"][] = $row["gene"];
                    $json_array["entrez_gene_id"][] = $row["entrez_gene_id"];
                    $json_array["ncbi_build"][] = $row["ncbi_build"];
                    $json_array["chrom"][] = $row["chrom"];
                    $json_array["start"][] = $row["start"];
                    $json_array["end"][] = $row["end"];
                    $json_array["variant_class"][] = $row["variant_class"];
                    $json_array["variant_type"][] = $row["variant_type"];
                    $json_array["ref_allele"][] = $row["ref_allele"];
                    $json_array["tumor_seq_allele2"][] = $row["tumor_seq_allele2"];
                    $json_array["dbsnp_rs"][] = $row["dbsnp_rs"];
                    $json_array["tumor_sample_barcode"][] = $row["tumor_sample_barcode"];
                    $json_array["genome_change"][] = $row["genome_change"];
                    $json_array["annotation_transcript"][] = $row["annotation_transcript"];
                    $json_array["transcript_exon"][] = $row["transcript_exon"];
                    $json_array["cDNA_change"][] = $row["cDNA_change"];
                    $json_array["codon_change"][] = $row["codon_change"];
                    $json_array["protein_change"][] = $row["protein_change"];
                    $json_array["disease"][] = $row["disease"];
                    //$json_array["reference_url"][]=$row["reference_url"];
//$json_array["reference"][]=$row["reference"];
//$json_array["remarks"][]=$row["remarks"];

                    $ucsc_url = "https://genome.ucsc.edu/cgi-bin/hgTracks?db=hg19&lastVirtModeType=default&lastVirtModeExtraState=&virtModeType=default&virtMode=0&nonVirtPosition=&position=" . $row['chrom'] . "%3A" . $row['start'] . "-" . $row['end'] . "&hgsid=783385835_z0061mD0u0xo6HFQCdLHaeOZp9UA";

                    echo "<tr>";
                    echo "<td style='border:0.1px solid #ccc;' >esj" . h($row['esj_id']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['gene']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='https://www.ncbi.nlm.nih.gov/gene/" . h($row['entrez_gene_id']) . "'>" . htmlspecialchars($row['entrez_gene_id']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['disease']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['chrom']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['start']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['end']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['genome_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='$ucsc_url'>" . htmlspecialchars($row['chrom'] . ':' . h($row['start']) . '-' . $row['end']) . "</a></td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['cDNA_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['codon_change']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['protein_change']) . "</td>";

                    if ($row['variant_class'] == 'Silent') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='green'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Missense_Mutation' || $row['variant_class'] == 'In_Frame_Del' || $row['variant_class'] == 'In_Frame_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='gold'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'Nonsense_Mutation' || $row['variant_class'] == 'Nonstop_Mutation' || $row['variant_class'] == 'Splice_Site' || $row['variant_class'] == 'Frame_Shift_Del' || $row['variant_class'] == 'Frame_Shift_Ins' || $row['variant_class'] == 'Start_Codon_Del' || $row['variant_class'] == 'Start_Codon_Ins' || $row['variant_class'] == 'Start_Codon_SNP' || $row['variant_class'] == 'Stop_Codon_Del' || $row['variant_class'] == 'Stop_Codon_Ins') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='red'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/UTR/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if (preg_match('/Flank/', $row['variant_class'])) {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }
                    if ($row['variant_class'] == 'De_novo_Start_InFrame' || $row['variant_class'] == 'De_novo_Start_OutOfFrame' || $row['variant_class'] == 'IGR' || $row['variant_class'] == 'Intron' || $row['variant_class'] == 'ncRNA') {
                        echo "<td style='border:0.1px solid #ccc;' ><font color='black'>" . h($row['variant_class']) . "</font></td>";
                    }

                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['variant_type']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['ref_allele']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_seq_allele2']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['dbsnp_rs']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['tumor_sample_barcode']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['annotation_transcript']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_strand']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_exon']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' >" . h($row['transcript_position']) . "</td>";
                    echo "<td style='border:0.1px solid #ccc;' ><a target='_blank' href='" . h($row['reference_url']) . "'>" . htmlspecialchars($row['reference']) . "</a></td>";
                    //echo "<td style='border:0.1px solid #ccc;' >" . h($row['remarks']) . "</td>";
                    echo "</tr>";

                }
                db_free_result($result);
            }

            db_close($con);

            $time2 = microtime(true);
            //echo 'script execution time: ' . ($time2 - $time1);

            ?>


            <script language='javascript' type='text/javascript'>
                $(document).ready(function () {
                    var table = $('table.display').DataTable({
                        dom: 'Bflrtip',
                        //dom: 'BSflrtip',
                        bSort: true,
                        //dom: "<'row'<'col-sm-12 col-md-4'B><'col-sm-12 col-md-4'l><'col-sm-12 col-md-4'f>>" + "<'row'<'col-sm-12'tr>>" + "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                        lengthChange: true,
                        //        lengthChange: false,
                        pageLength: 100,
                        ordering: true,
                        order: [
                            [0, 'desc']
                        ],
                        scrollX: true,
                        scrollY: 300,
                        paging: true,
                        deferRender: true,
                        //  orderClasses:false,
                        //    autoWidth:true,
                        //        fixedHeader: true,
                        //select: true,
                        //stateSave: true,
                        searchHighlight: true,
                        buttons: ['excel', 'colvis']

                    });

                    $('table.display tbody')
                        .on('mouseenter', 'td', function () {
                            var colIdx = table.cell(this).index().column;
                            $(table.cells().nodes()).removeClass('highlight');
                            $(table.column(colIdx).nodes()).addClass('highlight');
                        });

                    //highlight search term

                    table.on('draw', function () {
                        var body = $(table.table().body());
                        body.unhighlight();
                        body.highlight(table.search());
                    });

                });
            </script>
            <style>
                td.highlight {
                    background-color: whitesmoke !important;
                }
            </style>

            <style>
                div.dataTables_wrapper {
                    margin-bottom: 0.1em;
                }
            </style>

            <br><br>
</body>

</html>
