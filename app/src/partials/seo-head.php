<?php
/**
 * Centralized <head> SEO, Open Graph, Twitter Card, and Rybbit analytics partial.
 *
 * Expected optional variables from the including page:
 *   $page_title       (string) Document <title> & og:title
 *   $page_description (string) Meta description & og:description
 *   $page_canonical   (string) Canonical URL & og:url
 *   $page_robots      (string) Optional robots directive (e.g. "noindex, nofollow")
 *   $page_og_type     (string) Default "website"
 *   $page_og_image    (string) Default portal banner/logo URL
 */

$seo_esc = static function ($value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$seo_base_url = 'https://research.nibmg.ac.in/dbgenvoc';
$seo_site_name = 'dbGENVOC | BRIC-NIBMG';

$seo_title = $page_title ?? $seo_site_name;
$seo_description = $page_description ?? '';
$seo_canonical = $page_canonical ?? '';
$seo_robots = $page_robots ?? '';
$seo_og_type = $page_og_type ?? 'website';
$seo_og_image = $page_og_image ?? ($seo_base_url . '/assets/img/og-image.png');

$rybbit_site_id = trim((string) (getenv('RYBBIT_SITE_ID') ?: ''));
$rybbit_script_url = trim((string) (getenv('RYBBIT_SCRIPT_URL') ?: '/analytics/api/script.js'));
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#5DADE2">
<link rel="icon" type="image/png" href="/dbgenvoc/assets/img/favicon.png" media="(prefers-color-scheme: light)">
<link rel="icon" type="image/png" href="/dbgenvoc/assets/img/favicon-dark.png" media="(prefers-color-scheme: dark)">
<link rel="icon" type="image/png" href="/dbgenvoc/assets/img/favicon-96x96.png" sizes="96x96">
<link rel="icon" type="image/svg+xml" href="/dbgenvoc/assets/img/favicon.svg">
<link rel="shortcut icon" href="/dbgenvoc/assets/img/favicon.ico">
<link rel="apple-touch-icon" sizes="180x180" href="/dbgenvoc/assets/img/apple-touch-icon.png">
<link rel="manifest" href="/dbgenvoc/assets/img/site.webmanifest">
<meta name="apple-mobile-web-app-title" content="dbGENVOC">
<title><?php echo $seo_esc($seo_title); ?></title>
<?php if ($seo_description !== ''): ?>
	<meta name="description" content="<?php echo $seo_esc($seo_description); ?>">
<?php endif; ?>
<?php if ($seo_robots !== ''): ?>
	<meta name="robots" content="<?php echo $seo_esc($seo_robots); ?>">
<?php endif; ?>
<?php if ($seo_canonical !== ''): ?>
	<link rel="canonical" href="<?php echo $seo_esc($seo_canonical); ?>">
<?php endif; ?>
<meta property="og:site_name" content="<?php echo $seo_esc($seo_site_name); ?>">
<meta property="og:locale" content="en_US">
<meta property="og:type" content="<?php echo $seo_esc($seo_og_type); ?>">
<meta property="og:title" content="<?php echo $seo_esc($seo_title); ?>">
<?php if ($seo_description !== ''): ?>
	<meta property="og:description" content="<?php echo $seo_esc($seo_description); ?>">
<?php endif; ?>
<?php if ($seo_canonical !== ''): ?>
	<meta property="og:url" content="<?php echo $seo_esc($seo_canonical); ?>">
<?php endif; ?>
<meta property="og:image" content="<?php echo $seo_esc($seo_og_image); ?>">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="dbGENVOC — Database of Genomic Variants of Oral Cancer (BRIC-NIBMG)">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo $seo_esc($seo_title); ?>">
<?php if ($seo_description !== ''): ?>
	<meta name="twitter:description" content="<?php echo $seo_esc($seo_description); ?>">
<?php endif; ?>
<meta name="twitter:image" content="<?php echo $seo_esc($seo_og_image); ?>">
<meta name="twitter:image:alt" content="dbGENVOC — Database of Genomic Variants of Oral Cancer (BRIC-NIBMG)">
<link rel="stylesheet" href="/dbgenvoc/assets/css/responsive.css">
<?php if ($rybbit_site_id !== '' && $rybbit_script_url !== ''): ?>
	<script src="<?php echo $seo_esc($rybbit_script_url); ?>" data-site-id="<?php echo $seo_esc($rybbit_site_id); ?>"
		defer></script>
<?php endif; ?>