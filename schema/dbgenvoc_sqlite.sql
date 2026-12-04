-- dbGENVOC SQLite schema.
--
-- Columns are taken from the queries in the live PHP code (result.php,
-- login.php, register.php, contact.php, verify.php, backend-search.php,
-- samplesearch.php, backpathsearch.php).
--
-- Notes:
--  * Gene/sample lookups must be case-insensitive to match the previous MySQL
--    behaviour, so the indexed columns use COLLATE NOCASE and the PHP code
--    appends COLLATE NOCASE to the comparisons (see app/config.php DB_CI).
--  * Apply with:  sqlite3 data/dbgenvoc.sqlite < schema/dbgenvoc_sqlite.sql

PRAGMA journal_mode = WAL;

-- ------------------------------------------------------------------
-- Variant tables (one per dbGENVOC data section)
-- ------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS exome_somatic (
    esm_id               INTEGER PRIMARY KEY AUTOINCREMENT,
    gene                 TEXT,
    entrez_gene_id       TEXT,
    ncbi_build           TEXT,
    chrom                TEXT,
    start                INTEGER,
    end                  INTEGER,
    variant_class        TEXT,
    variant_type         TEXT,
    ref_allele           TEXT,
    tumor_seq_allele2    TEXT,
    dbsnp_rs             TEXT,
    sample_id            TEXT,
    genome_change        TEXT,
    annotation_transcript TEXT,
    transcript_strand    TEXT,
    transcript_exon      TEXT,
    transcript_position  TEXT,
    cDNA_change          TEXT,
    codon_change         TEXT,
    protein_change       TEXT,
    disease              TEXT,
    reference_url        TEXT,
    reference            TEXT
);

CREATE TABLE IF NOT EXISTS exome_germline (
    egm_id               INTEGER PRIMARY KEY AUTOINCREMENT,
    gene                 TEXT,
    entrez_gene_id       TEXT,
    ncbi_build           TEXT,
    chrom                TEXT,
    start                INTEGER,
    end                  INTEGER,
    variant_class        TEXT,
    variant_type         TEXT,
    ref_allele           TEXT,
    tumor_seq_allele2    TEXT,
    dbsnp_rs             TEXT,
    sample_id            TEXT,
    genome_change        TEXT,
    annotation_transcript TEXT,
    transcript_strand    TEXT,
    transcript_exon      TEXT,
    transcript_position  TEXT,
    cDNA_change          TEXT,
    codon_change         TEXT,
    protein_change       TEXT,
    disease              TEXT,
    reference_url        TEXT,
    reference            TEXT
);

CREATE TABLE IF NOT EXISTS wg_somatic (
    wsm_id               INTEGER PRIMARY KEY AUTOINCREMENT,
    gene                 TEXT,
    entrez_gene_id       TEXT,
    ncbi_build           TEXT,
    chrom                TEXT,
    start                INTEGER,
    end                  INTEGER,
    variant_class        TEXT,
    variant_type         TEXT,
    ref_allele           TEXT,
    tumor_seq_allele2    TEXT,
    dbsnp_rs             TEXT,
    sample_id            TEXT,
    genome_change        TEXT,
    annotation_transcript TEXT,
    transcript_strand    TEXT,
    transcript_exon      TEXT,
    transcript_position  TEXT,
    cDNA_change          TEXT,
    codon_change         TEXT,
    protein_change       TEXT,
    disease              TEXT,
    reference_url        TEXT,
    reference            TEXT
);

CREATE TABLE IF NOT EXISTS wg_germline (
    wgm_id               INTEGER PRIMARY KEY AUTOINCREMENT,
    gene                 TEXT,
    entrez_gene_id       TEXT,
    ncbi_build           TEXT,
    chrom                TEXT,
    start                INTEGER,
    end                  INTEGER,
    variant_class        TEXT,
    variant_type         TEXT,
    ref_allele           TEXT,
    tumor_seq_allele2    TEXT,
    dbsnp_rs             TEXT,
    sample_id            TEXT,
    genome_change        TEXT,
    annotation_transcript TEXT,
    transcript_strand    TEXT,
    transcript_exon      TEXT,
    transcript_position  TEXT,
    cDNA_change          TEXT,
    codon_change         TEXT,
    protein_change       TEXT,
    disease              TEXT,
    reference_url        TEXT,
    reference            TEXT
);

CREATE TABLE IF NOT EXISTS es_tcga (
    tcga_id              INTEGER PRIMARY KEY AUTOINCREMENT,
    gene                 TEXT,
    entrez_gene_id       TEXT,
    ncbi_build           TEXT,
    chrom                TEXT,
    start                INTEGER,
    end                  INTEGER,
    variant_class        TEXT,
    variant_type         TEXT,
    ref_allele           TEXT,
    tumor_seq_allele2    TEXT,
    dbsnp_rs             TEXT,
    tumor_sample_barcode TEXT,
    genome_change        TEXT,
    annotation_transcript TEXT,
    transcript_strand    TEXT,
    transcript_exon      TEXT,
    transcript_position  TEXT,
    cDNA_change          TEXT,
    codon_change         TEXT,
    protein_change       TEXT,
    disease              TEXT,
    reference_url        TEXT,
    reference            TEXT
);

CREATE TABLE IF NOT EXISTS es_journal (
    esj_id               INTEGER PRIMARY KEY AUTOINCREMENT,
    gene                 TEXT,
    entrez_gene_id       TEXT,
    ncbi_build           TEXT,
    chrom                TEXT,
    start                INTEGER,
    end                  INTEGER,
    variant_class        TEXT,
    variant_type         TEXT,
    ref_allele           TEXT,
    tumor_seq_allele2    TEXT,
    dbsnp_rs             TEXT,
    tumor_sample_barcode TEXT,
    genome_change        TEXT,
    annotation_transcript TEXT,
    transcript_strand    TEXT,
    transcript_exon      TEXT,
    transcript_position  TEXT,
    cDNA_change          TEXT,
    codon_change         TEXT,
    protein_change       TEXT,
    disease              TEXT,
    reference_url        TEXT,
    reference            TEXT
);

-- ------------------------------------------------------------------
-- Lookup / annotation tables
-- ------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS uniprot_fixed (
    Row_Index   INTEGER,
    Hugo_Symbol TEXT,
    Accession_Id TEXT,
    Structure   TEXT
);

CREATE TABLE IF NOT EXISTS genelist (
    gene TEXT
);

CREATE TABLE IF NOT EXISTS samplelist (
    sample_id TEXT
);

CREATE TABLE IF NOT EXISTS pathway (
    pathway_name TEXT,
    path_gene    TEXT
);

-- ------------------------------------------------------------------
-- Users / registration / feedback
-- ------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS users_request (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    name         TEXT,
    email        TEXT,
    designation  TEXT,
    affiliation  TEXT,
    phone_number TEXT,
    research     TEXT,
    username     TEXT,
    password     TEXT,
    hash         TEXT,
    active       INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS users (
    id     INTEGER PRIMARY KEY AUTOINCREMENT,
    email  TEXT,
    hash   TEXT,
    active INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS feedback (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    name     TEXT,
    email    TEXT,
    feedback TEXT
);

-- ------------------------------------------------------------------
-- Indexes (the performance fix: every search filter gets an index).
-- MySQL equivalents are in schema/indexes_mysql.sql.
-- ------------------------------------------------------------------

CREATE INDEX IF NOT EXISTS idx_exome_somatic_gene   ON exome_somatic (gene COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_exome_somatic_sample ON exome_somatic (sample_id COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_exome_somatic_region ON exome_somatic (chrom, start, end);

CREATE INDEX IF NOT EXISTS idx_exome_germline_gene   ON exome_germline (gene COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_exome_germline_sample ON exome_germline (sample_id COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_exome_germline_region ON exome_germline (chrom, start, end);

CREATE INDEX IF NOT EXISTS idx_wg_somatic_gene   ON wg_somatic (gene COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_wg_somatic_sample ON wg_somatic (sample_id COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_wg_somatic_region ON wg_somatic (chrom, start, end);

CREATE INDEX IF NOT EXISTS idx_wg_germline_gene   ON wg_germline (gene COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_wg_germline_sample ON wg_germline (sample_id COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_wg_germline_region ON wg_germline (chrom, start, end);

CREATE INDEX IF NOT EXISTS idx_es_tcga_gene   ON es_tcga (gene COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_es_tcga_sample ON es_tcga (tumor_sample_barcode COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_es_tcga_region ON es_tcga (chrom, start, end);

CREATE INDEX IF NOT EXISTS idx_es_journal_gene   ON es_journal (gene COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_es_journal_sample ON es_journal (tumor_sample_barcode COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_es_journal_region ON es_journal (chrom, start, end);

CREATE INDEX IF NOT EXISTS idx_uniprot_hugo ON uniprot_fixed (Hugo_Symbol COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_genelist_gene ON genelist (gene COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_samplelist_sample ON samplelist (sample_id COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_pathway_name ON pathway (pathway_name COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_users_request_username ON users_request (username COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_users_email ON users (email);
