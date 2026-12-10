<?php
/**
 * dbGENVOC search parser/query-builder tests. Run: php tests/parser_test.php
 * No database needed. Exits non-zero on the first failure.
 */
require_once __DIR__ . '/../app/src/search_parser.php';
require_once __DIR__ . '/../app/src/search_queries.php';

$failures = 0;
function check($label, $cond)
{
    global $failures;
    if ($cond) {
        echo "ok   $label\n";
    } else {
        echo "FAIL $label\n";
        $failures++;
    }
}

// --- Region parsing -------------------------------------------------------
$p = dbgenvoc_parse_search('chr1:915188-1015188');
check('chr1 region parses', ($p['type'] ?? '') === 'region');
check('chr1 where clause', ($p['where'] ?? '') === '(chrom = ? AND start BETWEEN ? AND ? AND end BETWEEN ? AND ?)');
check('chr1 params', ($p['params'] ?? []) === ['chr1', 915188, 1015188, 915188, 1015188]);

$p = dbgenvoc_parse_search('chr10:915188-1015188'); // the chr10/chr20 bug
check('chr10 region parses', ($p['type'] ?? '') === 'region');
check('chr10 chrom param', ($p['params'][0] ?? '') === 'chr10');

$p = dbgenvoc_parse_search('chr20:100-200');
check('chr20 region parses', ($p['type'] ?? '') === 'region');

$p = dbgenvoc_parse_search('chrX:100-200');
check('chrX region parses', ($p['type'] ?? '') === 'region');

$p = dbgenvoc_parse_search('chr22:100-200');
check('chr22 region parses', ($p['type'] ?? '') === 'region');

$p = dbgenvoc_parse_search('chrM:100'); // single position, start == end
check('chrM single position', ($p['type'] ?? '') === 'region' && $p['start'] === '100' && $p['end'] === '100');

$p = dbgenvoc_parse_search('chr1:915188-1015188, chr13:32910626-32910736, chr17:7577094-7577204');
check('multi-region parses', ($p['type'] ?? '') === 'region');
check('multi-region 3 clauses', substr_count($p['where'] ?? '', 'chrom = ?') === 3);
check('multi-region 15 params', count($p['params'] ?? []) === 15);

$p = dbgenvoc_parse_search('chr1:915188-1115188'); // 100 kb + 1 over
check('oversized single region rejected', isset($p['error']));
$p = dbgenvoc_parse_search('chr1:915188-915288, chr2:915188-915488'); // second region 300 bp
check('oversized multi-region rejected', isset($p['error']));
$p = dbgenvoc_parse_search('chr1:915188-915288, chr2:915188-915300'); // second region 112 bp
check('112 bp second region rejected', isset($p['error']));
$p = dbgenvoc_parse_search('chr2:915188-915188, chr2:915188-915288'); // 100 bp second region ok
check('100 bp second region accepted', ($p['type'] ?? '') === 'region');
$p = dbgenvoc_parse_search('chr2:200-100');
check('start > end rejected', isset($p['error']));
$p = dbgenvoc_parse_search('chr1:100-200,' . str_repeat('chr2:100-100,', 105) . 'chr3:100-100');
check('more than 100 regions rejected', isset($p['error']));

// --- Gene searches ----------------------------------------------------------
$p = dbgenvoc_parse_search('FAT1');
check('single gene', ($p['type'] ?? '') === 'gene' && ($p['where'] ?? '') === 'gene = ?');
$p = dbgenvoc_parse_search('FAT1', ' COLLATE NOCASE');
check('single gene with CI suffix', ($p['where'] ?? '') === 'gene = ? COLLATE NOCASE');
$p = dbgenvoc_parse_search('TP53 BRCA2 NOTCH1');
check('multi-gene parses', ($p['type'] ?? '') === 'genes');
check('multi-gene 3 placeholders', ($p['where'] ?? '') === 'gene  IN (?,?,?)' || ($p['where'] ?? '') === 'gene IN (?,?,?)');
check('multi-gene params', ($p['params'] ?? []) === ['TP53', 'BRCA2', 'NOTCH1']);
$p = dbgenvoc_parse_search(implode(',', array_map(fn($i) => 'G' . $i, range(1, 601))));
check('more than 600 genes rejected', isset($p['error']));
$p = dbgenvoc_parse_search('chr1:100-200', ' COLLATE NOCASE');
check('db_ci unused in region where', !str_contains($p['where'], 'COLLATE'));

// --- Query builder: string equivalence with the pre-refactor literals ------
$CI = '';
$where_region = '(chrom = ? AND start BETWEEN ? AND ? AND end BETWEEN ? AND ?)';
$Q = dbgenvoc_search_queries($where_region, $CI);
check('es count identical', $Q['exome_somatic']['count'] === "select count(*) from exome_somatic where $where_region");
check('es select identical', $Q['exome_somatic']['select'] === 'select esm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from exome_somatic where ' . $where_region);
check('eg select identical', $Q['exome_germline']['select'] === 'select egm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from exome_germline where ' . $where_region);
check('ws select identical', $Q['wg_somatic']['select'] === 'select wsm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from wg_somatic where ' . $where_region);
check('wg select identical', $Q['wg_germline']['select'] === 'select wgm_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,sample_id,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from wg_germline where ' . $where_region);
check('tcga select identical', $Q['es_tcga']['select'] === 'select tcga_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_tcga where ' . $where_region);
check('esj select identical', $Q['es_journal']['select'] === 'select esj_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_journal where ' . $where_region);

$Q = dbgenvoc_search_queries('gene = ?' . $CI, $CI);
check('single-gene count identical', $Q['exome_somatic']['count'] === 'select count(*) from exome_somatic where gene = ?');
check('single-gene tcga select identical', $Q['es_tcga']['select'] === 'select tcga_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_tcga where gene = ?');

$Q = dbgenvoc_search_queries('gene  IN (?,?,?)', $CI, array(
    'exome_somatic' => 'sample_id = ?',
    'exome_germline' => 'sample_id = ?',
    'wg_somatic' => 'sample_id = ?',
    'wg_germline' => 'sample_id = ?',
    'es_tcga' => 'tumor_sample_barcode = ?',
    'es_journal' => 'tumor_sample_barcode = ?',
));
check('sample-fallback count identical', $Q['exome_somatic']['count'] === 'select count(*) from exome_somatic where sample_id = ?');
check('sample-fallback esj select identical', $Q['es_journal']['select'] === 'select esj_id,gene,entrez_gene_id,ncbi_build,chrom,start,end,variant_class,variant_type,ref_allele,tumor_seq_allele2,dbsnp_rs,tumor_sample_barcode,genome_change,annotation_transcript,transcript_strand,transcript_exon,transcript_position,cDNA_change,codon_change,protein_change,disease,reference_url,reference from es_journal where tumor_sample_barcode = ?');

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);
