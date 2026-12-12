# #0012 Clicking Return to previous page or browser Back on results.php triggered Confirm Form Resubmission because Exome/Whole Genome tab buttons used POST

- 2026-12-11T20:09:54Z `issue`: Clicking Return to previous page or browser Back on results.php triggered Confirm Form Resubmission because Exome/Whole Genome tab buttons used POST [app/public/results.php]
- 2026-12-11T20:09:54Z `fix`: Switched Exome and Whole Genome tab buttons in app/public/results.php from POST to GET (?name=...&tab=exsm|wsm) while keeping POST fallback compatibility, eliminating browser form-resubmission prompts and enabling FastCGI caching on both tabs. [app/public/results.php]
