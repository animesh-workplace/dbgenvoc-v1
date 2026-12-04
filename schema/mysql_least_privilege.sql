-- Least-privilege grants for the dbGENVOC MySQL application user.
--
-- The 10 genomic/lookup tables are strictly SELECT-only.
-- Only users_request, users, and feedback permit INSERT/UPDATE (no DELETE, DROP, ALTER, CREATE, FILE).
--
-- Note: Adjust 'cancerdb'@'%' and `userdb` if you customized DB_USERNAME or DB_NAME in .env.

REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'cancerdb'@'%';

-- Read-only genomic and lookup tables
GRANT SELECT ON `userdb`.`exome_somatic`  TO 'cancerdb'@'%';
GRANT SELECT ON `userdb`.`exome_germline` TO 'cancerdb'@'%';
GRANT SELECT ON `userdb`.`wg_somatic`     TO 'cancerdb'@'%';
GRANT SELECT ON `userdb`.`wg_germline`    TO 'cancerdb'@'%';
GRANT SELECT ON `userdb`.`es_tcga`        TO 'cancerdb'@'%';
GRANT SELECT ON `userdb`.`es_journal`     TO 'cancerdb'@'%';
GRANT SELECT ON `userdb`.`uniprot_fixed`  TO 'cancerdb'@'%';
GRANT SELECT ON `userdb`.`genelist`       TO 'cancerdb'@'%';
GRANT SELECT ON `userdb`.`samplelist`     TO 'cancerdb'@'%';
GRANT SELECT ON `userdb`.`pathway`        TO 'cancerdb'@'%';

-- Writable application-state tables (no DELETE / DROP / ALTER)
GRANT SELECT, INSERT, UPDATE ON `userdb`.`users_request` TO 'cancerdb'@'%';
GRANT SELECT, INSERT, UPDATE ON `userdb`.`users`         TO 'cancerdb'@'%';
GRANT SELECT, INSERT         ON `userdb`.`feedback`      TO 'cancerdb'@'%';

FLUSH PRIVILEGES;
