-- Index definitions for the existing MySQL database (userdb).
--
-- The application previously had no index DDL in the repository; every search
-- did a full table scan on the multi-GB variant tables. Run these once on the
-- MySQL server (adjust table names if yours differ, e.g. wg_somatic_nibmg).
-- Building them may take a while on large tables; run off-peak.

ALTER TABLE exome_somatic  ADD INDEX idx_gene (gene), ADD INDEX idx_sample (sample_id), ADD INDEX idx_region (chrom, start, end);
ALTER TABLE exome_germline ADD INDEX idx_gene (gene), ADD INDEX idx_sample (sample_id), ADD INDEX idx_region (chrom, start, end);
ALTER TABLE wg_somatic     ADD INDEX idx_gene (gene), ADD INDEX idx_sample (sample_id), ADD INDEX idx_region (chrom, start, end);
ALTER TABLE wg_germline    ADD INDEX idx_gene (gene), ADD INDEX idx_sample (sample_id), ADD INDEX idx_region (chrom, start, end);
ALTER TABLE es_tcga        ADD INDEX idx_gene (gene), ADD INDEX idx_sample (tumor_sample_barcode), ADD INDEX idx_region (chrom, start, end);
ALTER TABLE es_journal     ADD INDEX idx_gene (gene), ADD INDEX idx_sample (tumor_sample_barcode), ADD INDEX idx_region (chrom, start, end);

ALTER TABLE uniprot_fixed ADD INDEX idx_hugo (Hugo_Symbol);
ALTER TABLE genelist      ADD INDEX idx_gene (gene);
ALTER TABLE samplelist    ADD INDEX idx_sample (sample_id);
ALTER TABLE pathway       ADD INDEX idx_name (pathway_name);
ALTER TABLE users_request ADD INDEX idx_username (username);
ALTER TABLE users         ADD INDEX idx_email (email);
