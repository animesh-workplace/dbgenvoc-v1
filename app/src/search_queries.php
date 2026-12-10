<?php
/**
 * Query builders for dbGENVOC results.php.
 *
 * The six variant tables share one WHERE clause but differ in id column,
 * sample column and nothing else. This replaces twelve hand-pasted
 * COUNT/SELECT strings (one count + one select per table, per branch).
 */

/** The variant tables and the columns results.php reads from each. */
function dbgenvoc_search_tables(): array
{
    return array(
        'exome_somatic'  => array('id' => 'esm_id',  'sample' => 'sample_id'),
        'exome_germline' => array('id' => 'egm_id',  'sample' => 'sample_id'),
        'wg_somatic'     => array('id' => 'wsm_id',  'sample' => 'sample_id'),
        'wg_germline'    => array('id' => 'wgm_id',  'sample' => 'sample_id'),
        'es_tcga'        => array('id' => 'tcga_id', 'sample' => 'tumor_sample_barcode'),
        'es_journal'     => array('id' => 'esj_id',  'sample' => 'tumor_sample_barcode'),
    );
}

/**
 * Build the COUNT and SELECT queries for every variant table.
 *
 * @param string $where_sql        Shared WHERE fragment (without "where").
 * @param string $db_ci            Case-insensitivity suffix for the driver.
 * @param array  $where_overrides  Optional table => WHERE fragment overrides
 *                                 (used by the sample-id fallback search).
 * @return array table => array('count' => sql, 'select' => sql)
 */
function dbgenvoc_search_queries(string $where_sql, string $db_ci = '', array $where_overrides = array()): array
{
    $cols_head = 'gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs';
    $cols_tail = 'genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference';

    $out = array();
    foreach (dbgenvoc_search_tables() as $table => $info) {
        $where = array_key_exists($table, $where_overrides) ? $where_overrides[$table] : $where_sql;
        $cols = $info['id'] . ',' . $cols_head . ',' . $info['sample'] . ',' . $cols_tail;
        $out[$table] = array(
            'count'  => "select count(*) from $table where $where",
            'select' => "select $cols from $table where $where",
        );
    }
    return $out;
}
