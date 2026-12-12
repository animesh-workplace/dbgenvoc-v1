# #0011 Whole Genome Somatic (POST wsm) on results.php returned empty when user had no prior PHPSESSID session, and wf_som() read undefined $row['tumor_sample_barcode'] instead of sample_id

- 2026-12-11T19:29:40Z `issue`: Whole Genome Somatic (POST wsm) on results.php returned empty when user had no prior PHPSESSID session, and wf_som() read undefined $row['tumor_sample_barcode'] instead of sample_id [app/public/results.php]
- 2026-12-11T19:29:41Z `fix`: Updated results.php line 94 to parse $_GET['name'] on both GET and POST requests (independent of $_SESSION['load']), and updated wf_som() (and sibling functions) to read $row['sample_id'] ?? $row['tumor_sample_barcode'] ?? ''. [app/public/results.php]
