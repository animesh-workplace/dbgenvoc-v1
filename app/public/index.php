<?php
if (!empty($_COOKIE[session_name()])) {
	session_start();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
	<?php
	$page_title = 'dbGENVOC | BRIC-NIBMG';
	$page_description = 'dbGENVOC is a free, curated genomic database of somatic and germline variants in Indian oral cancer, TCGA-HNSCC, and peer-reviewed studies, maintained by BRIC-NIBMG.';
	$page_canonical = 'https://research.nibmg.ac.in/dbgenvoc/';
	require __DIR__ . '/../src/partials/seo-head.php';
	?>
	<link rel="stylesheet" href="/dbgenvoc/assets/css/vendor/bootstrap.min.css">
	<script src="/dbgenvoc/assets/js/vendor/jquery.min.js"></script>
	<script src="/dbgenvoc/assets/js/vendor/popper.min.js"></script>
	<script src="/dbgenvoc/assets/js/vendor/bootstrap.min.js"></script>
	<script type="application/ld+json">
		{
		  "@context": "https://schema.org",
		  "@graph": [
		    {
		      "@type": "WebSite",
		      "@id": "https://research.nibmg.ac.in/dbgenvoc/#website",
		      "url": "https://research.nibmg.ac.in/dbgenvoc/",
		      "name": "dbGENVOC - Database of Genomic Variants of Oral Cancer",
		      "alternateName": "dbGENVOC",
		      "inLanguage": "en",
		      "publisher": {
		        "@id": "https://research.nibmg.ac.in/dbgenvoc/#organization"
		      },
		      "potentialAction": {
		        "@type": "SearchAction",
		        "target": {
		          "@type": "EntryPoint",
		          "urlTemplate": "https://research.nibmg.ac.in/dbgenvoc/results.php?name={search_term_string}"
		        },
		        "query-input": "required name=search_term_string"
		      }
		    },
		    {
		      "@type": "Organization",
		      "@id": "https://research.nibmg.ac.in/dbgenvoc/#organization",
		      "name": "BRIC-NIBMG (National Institute of Biomedical Genomics)",
		      "url": "https://www.nibmg.ac.in"
		    },
		    {
		      "@type": "Dataset",
		      "@id": "https://research.nibmg.ac.in/dbgenvoc/#dataset",
		      "name": "dbGENVOC: Database of Genomic Variants of Oral Cancer",
		      "alternateName": "dbGENVOC",
		      "description": "Curated somatic and germline genomic variants from Indian oral cancer patients (whole-exome and whole-genome), TCGA-HNSCC, and peer-reviewed studies.",
		      "url": "https://research.nibmg.ac.in/dbgenvoc/",
		      "sameAs": "https://doi.org/10.1093/database/baab034",
		      "identifier": "https://doi.org/10.1093/database/baab034",
		      "inLanguage": "en",
		      "isAccessibleForFree": true,
		      "keywords": [
		        "oral cancer",
		        "OSCC",
		        "genomic variants",
		        "somatic variants",
		        "germline variants",
		        "TCGA-HNSCC",
		        "whole-exome sequencing",
		        "whole-genome sequencing",
		        "India",
		        "NIBMG"
		      ],
		      "measurementTechnique": [
		        "Whole-exome sequencing",
		        "Whole-genome sequencing"
		      ],
		      "variableMeasured": "Somatic and germline genomic variants",
		      "creator": {
		        "@id": "https://research.nibmg.ac.in/dbgenvoc/#organization"
		      },
		      "citation": {
		        "@type": "ScholarlyArticle",
		        "name": "dbGENVOC: database of GENomic Variants of Oral Cancer, with special reference to India",
		        "url": "https://doi.org/10.1093/database/baab034",
		        "identifier": "doi:10.1093/database/baab034",
		        "datePublished": "2021-05-28",
		        "isPartOf": {
		          "@type": "Periodical",
		          "name": "Database (Oxford)"
		        },
		        "author": [
		          { "@type": "Person", "name": "Pradhan S" },
		          { "@type": "Person", "name": "Das S" },
		          { "@type": "Person", "name": "Singh AK" },
		          { "@type": "Person", "name": "Das C" },
		          { "@type": "Person", "name": "Basu A" },
		          { "@type": "Person", "name": "Majumder PP" },
		          { "@type": "Person", "name": "Biswas NK" }
		        ]
		      }
		    }
		  ]
		}
		</script>
</head>


<style type="text/css">
	body {
		font-family: Arial, sans-serif;
	}

	.search-box {
		width: 600px;
		position: relative;
		display: inline-block;
		font-size: 14px;
	}

	.search-box input[type="text"] {
		height: 32px;
		padding: 5px 10px;
		border: 1px solid #CCCCCC;
		font-size: 14px;
	}

	.result {
		position: absolute;
		z-index: 999;
		top: 100%;
		left: 0;
	}

	.search-box input[type="text"],
	.result {
		width: 100%;
		box-sizing: border-box;
	}

	.result p {
		margin: 0;
		padding: 7px 10px;
		border: 0.1px solid #CCCCCC;
		border-top: none;
		cursor: pointer;
		background: #ffffff;
	}

	.result p:hover {
		background: #f2f2f2;
		//background: #00ff00;

	}
</style>

<style type="text/css">
	body {
		font-family: Arial, sans-serif;
	}

	.search-box1 {
		width: 600px;
		position: relative;
		display: inline-block;
		font-size: 14px;
	}

	.search-box1 input[type="text"] {
		height: 132px;
		padding: 5px 10px;
		border: 1px solid #CCCCCC;
		font-size: 12px;

	}

	.result1 {
		position: absolute;
		z-index: 999;
		top: 100%;
		left: 0;

	}

	.search-box1 input[type="text"],
	.result1 {
		width: 100%;
		box-sizing: border-box;

	}

	.result1 p {
		margin: 0;
		padding: 7px 10px;
		border: 0.1px solid #CCCCCC;
		border-top: none;
		cursor: pointer;
		background: #ffffff;
		word-break: break-all;

	}

	.result1 p: {
		background: #f2f2f2;
	}
</style>
<style type="text/css">
	body {
		font-family: Arail, sans-serif;
	}

	.search-box2 {
		width: 600px;
		position: relative;
		display: inline-block;
		font-size: 14px;
	}

	.search-box2 input[type="text"] {
		height: 32px;
		padding: 5px 10px;
		border: 1px solid #CCCCCC;
		font-size: 14px;
	}

	.result2 {
		position: absolute;
		z-index: 999;
		top: 100%;
		left: 0;
	}

	.search-box2 input[type="text"],
	.result {
		width: 100%;
		box-sizing: border-box;
	}

	.result2 p {
		margin: 0;
		padding: 7px 10px;
		border: 0.1px solid #CCCCCC;
		border-top: none;
		cursor: pointer;
		background: #ffffff;
	}

	.result2 p:hover {
		background: #f2f2f2;

	}
</style>


<body>
	<nav class="navbar navbar-expand navbar-light fixed-top" style="height:68px; background-color: #5DADE2;">
		<!--<a class="navbar-brand font-weight-bold" href="/dbgenvoc/" >
 <img src="/dbgenvoc/assets/img/dbgenvoc.png" alt="logo" style="width:150px;">
Oral Cancer Variants Database
</a>-->
		<a class="navbar-brand font-weight-bold" href="/dbgenvoc/">
			<img src="/dbgenvoc/assets/img/dbgenvoc.png" alt="dbGENVOC logo" style="width:500px;">
		</a>

		<button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#collapsibleNavbar">
			<span class="navbar-toggler-icon"></span>
		</button>

		<div class="collapse navbar-collapse justify-content-end" id="collapsibleNavbar">
			<ul class="navbar-nav">
				<li class="nav-item">
					<a class="nav-link font-weight-bold" href="/dbgenvoc/">Home</a>
				</li>
				<li class="nav-item">
					<a class="nav-link font-weight-bold" href="/dbgenvoc/help.php">Help</a>
				</li>
				<li class="nav-item">
					<a class="nav-link font-weight-bold" href="/dbgenvoc/contact.php">Contact Us</a>
				</li>
				<li class="nav-item">
					<?php
					if (!empty($_SESSION["loggedin"])) {
						?>
						<a class="nav-link font-weight-bold"
							href="/dbgenvoc/auth/logout.php"><b><?php echo htmlspecialchars($_SESSION["username"]); ?></b>
							log out</a>

						<?php
					}
					?>
				</li>

			</ul>
		</div>

		<a class="navbar-brand" href="https://www.nibmg.ac.in" target="_blank">
			<img src="/dbgenvoc/assets/img/nibmg.png" alt="NIBMG logo" style="width:100px;">
		</a>
	</nav><br><br>
	<br><br><br>
	<br>

	<br>
	<div class="container" style="border: 0.1px solid #ccc; padding: 10px;">
		<h1 class="h5 text-dark">About Genomic Variants of Oral Cancer Database</h1>
		<p class="font-weight-normal">
			dbGENVOC, a comprehensive, flexible database framework, developed with an aim to allow potential users to
			access, query, browse and download somatic variation data from Indian oral cancer patients. This database
			will store variant calls from various studies that uses massively parallel sequencing to generate
			genome-scale data. First release of dbGENVOC contains (i) ~24 million somatic variants derived from whole
			exome sequences of 100 Indian oral cancer patients and whole genome sequences of 5 oral cancer patients from
			India, (ii) somatic variation data from 220 patient samples drawn from the USA and analyzed by TCGA-HNSCC
			project and (iii) manually curated variation data of 118 patients from recently published peer-reviewed
			publications. Variants were identified by the community approved best practice protocol and annotated using
			multiple analytic pipeline. This repository has the potential to support advances in oral cancer research
			and will be a major step in moving forward from simply cataloging variants to gain insight into their
			significance. It is freely available and will be updated frequently with variation data from additional oral
			cancer patients.
		</p>
	</div>
	<br><br><br>

	<?php
	if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
		?>
		<!--
<div class="container">
	<p class="text-dark">Want to access dbGENVOC germline data? Please <a href="/dbgenvoc/auth/login.php">login</a>.</p>
</div>
-->
		<?php
	}
	?>
	<!--<script src="https://code.jquery.com/jquery-1.12.4.min.js"></script>-->
	<script type="text/javascript">
		$(document).ready(function () {
			$('.search-box input[type="text"]').on("keyup input", function () {
				var inputVal = $(this).val();
				var resultDropdown = $(this).siblings(".result");
				if (inputVal.length) {
					$.get("/dbgenvoc/api/search-genes.php", { term: inputVal }).done(function (data) {
						resultDropdown.html(data);
					});
				} else {
					resultDropdown.empty();
				}
			});

			$(document).on("click", ".result p", function () {
				$(this).parents(".search-box").find('input[type="text"]').val($(this).text());
				$(this).parent(".result").empty();
			});
		});
	</script>

	<script type="text/javascript">
		$(document).ready(function () {
			$('.search-box1 input[type="text"]').on("keyup input", function () {
				var inputVal = $(this).val();
				var resultDropdown = $(this).siblings(".result1");
				if (inputVal.length) {
					$.get("/dbgenvoc/api/search-pathways.php", { term: inputVal }).done(function (data) {
						resultDropdown.html(data);
					});
				} else {
					resultDropdown.empty();
				}
			});

			$(document).on("click", ".result1 p", function () {
				$(this).parents(".search-box1").find('input[type="text"]').val($(this).text());
				$(this).parent(".result1").empty();
			});
		});
	</script>

	<!--patient data-->
	<script type="text/javascript">
		$(document).ready(function () {
			$('.search-box2 input[type="text"]').on("keyup input", function () {
				var inputVal = $(this).val();
				var resultDropdown = $(this).siblings(".result2");
				if (inputVal.length) {
					$.get("/dbgenvoc/api/search-samples.php", { term: inputVal }).done(function (data) {
						resultDropdown.html(data);
					});
				} else {
					resultDropdown.empty();
				}
			});
			$(document).on("click", ".result2 p", function () {
				$(this).parents(".search-box2").find('input[type="text"]').val($(this).text());
				$(this).parent(".result2").empty();
			});
		});
	</script>


	<br>
	<form class="form-inline" name='form' method='get' action="/dbgenvoc/results.php">
		<!--<form class="form-inline" name='form' method='get' action="result-multiregion.php"> -->
		<!--<form class="form-inline" name='form' method='get' action="result-graph2.php"> -->
		<div class="container">
			<h2 class="h6 text-dark">Start using Oral Cancer Variants Database site by searching for gene OR a region.
			</h2>
			<div class="search-box">
				<input class="form-control" autocomplete="off" type="text" size="66" name="name" id="name"
					placeholder="Enter gene name or multiple gene names or region">

				<div class="result"></div>
			</div>
			<button class="btn btn-secondary" height="25px" type="submit">Search</button>
			<p class="font-weight-bold">Example Search:</p>
			<p class="text-dark">Gene: &nbsp;<a href="/dbgenvoc/results.php?name=fat1">FAT1</a></p>
			<p class="text-dark">Multiple genes: &nbsp;<a href="/dbgenvoc/results.php?name=TP53+BRCA2+NOTCH1">TP53 BRCA2
					NOTCH1</a></p>
			<p class="text-dark">Region: &nbsp;<a
					href="/dbgenvoc/results.php?name=chr1%3A915188-1015188">chr1:915188-1015188</a> </p>
			<!--<p class="text-dark">Multi-region: &nbsp;<a href="/dbgenvoc/results.php?name=chr1%3A915188-915298%2Cchr13%3A32910626-32910736%2Cchr17%3A7577094-7577204">chr1:915188-915298,chr13:32910626-32910736,chr17:7577094-7577204</a> or <a href="/dbgenvoc/results.php?name=chr1%3A915858%2C+chr2%3A179439275%2C+chr13%3A32910773">chr1:915858,chr2:179439275,chr13:32910773</a></p>-->
			<!--	<p class="text-dark">Multi-sites: &nbsp;<a href="/dbgenvoc/results.php?name=chr1%3A915858%2C+chr2%3A179439275%2C+chr13%3A32910773">chr1:915858,chr2:179439275,chr13:32910773</a></p>
-->

			<p class="text-dark">Multi-sites: &nbsp;<a
					href="/dbgenvoc/results.php?name=chr11%3A534289%2C+chr17%3A7578406%2C+chr17%3A7577538%2C+chr17%3A7577120">chr11:534289,chr17:7578406,chr17:7577538,chr17:7577120</a>
			</p>

		</div>
		<br>
	</form>
	<!--patient data
<style>
.dropbtn {
  background-color: #3498DB;
  color: white;
  padding: 10px;
  font-size: 14px;
  border: none;
}

.dropdown {
  position: relative;
  display: inline-block;
}

.dropdown-content {
  display: none;
  position: absolute;
  background-color: #f1f1f1;
  min-width: 160px;
  box-shadow: 0px 8px 12px 0px rgba(0,0,0,0.2);
  z-index: 1;
}

.dropdown-content a {
  color: black;
  padding: 12px 12px;
  text-decoration: none;
overflow: auto;
  display: block;
}
.dropdown-content a:hover {background-color: #ddd;}
.dropdown:hover .dropdown-content {display: block;}
.dropdown:hover .dropbtn {background-color: #3498DB;}
</style>-->
	<!--<div class="container">-->
	<!--<form name='form' method='get' action="/dbgenvoc/results.php">
<div class="container">
<div class="dropdown">
		<p class="text-dark">Patient id:&nbsp;<a href="/dbgenvoc/results.php?name=NIBMG-S501-GB">NIBMG-S501-GB</a>, &nbsp;<a href="/dbgenvoc/results.php?name=TCGA-BA-4074-01A-01D">TCGA-BA-4074-01A-01D</a>, &nbsp;<a href="/dbgenvoc/results.php?name=OT48">OT48</a>
-->
	<!--
  <button class="dropbtn">Patient id list</button</p>
  <div class="dropdown-content">
</div>
</div>-->

	<!-- <form name="form" method="get" action="/dbgenvoc/results.php">
			<div class="container">
				<p class="text-dark">
					Patient id:&nbsp;<a href="/dbgenvoc/results.php?name=NIBMG-F316-GB">NIBMG-F316-GB</a>,
					&nbsp;<a href="/dbgenvoc/results.php?name=TCGA-BA-7269-01A-11D">TCGA-BA-7269-01A-11D</a>,
					&nbsp;<a href="/dbgenvoc/results.php?name=OT54">OT54</a>
				</p>

				<div class="search-box2">
					<input
						class="form-control"
						align="top"
						autocomplete="off"
						type="text"
						name="name"
						id="name"
						placeholder="Enter patient id"
					/>
					<div class="result2"></div>
				</div>
				<button class="btn btn-secondary" height="25px" type="submit">Search</button>
			</div>
		</form> -->
	<script>
		//var pathway_var=<?php print json_encode($_SESSION['pathway'] ?? ''); ?>;
		//$(document).ready(function(){
		//if(pathway_var !==""){
		//$("#screen").load('pathgene1.php')
		//return;}
		//else {
		//setInterval(function(){
		//$("#screen").load('pathgene1.php')
		//}, 10);}
		//});
	</script>


	<div class="container">
		<form name='form' method='get' action="/dbgenvoc/results.php">
			<h2 class="h6 font-weight-bold">Query dbGENVOC by pathway:</h2>
			<div class="form-group">
				<div class="search-box1">
					<input class="form-control" align="top" autocomplete="off" type="text" name="name" id="path"
						placeholder="Enter pathway">
					<div class="result1"></div>
				</div>
			</div>
			<!--
<div class="form-group" id="screen">
</div>
-->
			<br>
			<button class="btn btn-secondary" height="25px" type="submit">Search</button>
			<button class="btn btn-secondary" height="25px" type="reset" value="Reset">Reset</button>

		</form>
	</div>
	<br><br><br>
	<div class="container" style="border: 0.1px solid #ccc; padding: 10px;">
		<h2 class="h5 text-dark">Reference:</h2>
		<p class="font-weight-normal"> Pradhan S, Das S, Singh AK, Das C, Basu A, Majumder PP, Biswas NK. <b>dbGENVOC:
				database of GENomic Variants of Oral Cancer, with special reference to India.</b> Database (Oxford).
			2021 May 28;2021:baab034. doi: 10.1093/database/baab034. PMID: 34048545; PMCID: PMC8163239.</p>
	</div>
	<br><br><br>

	<?php
	$_SESSION["load"] = 0;
	$samplegraph = 0;
	?>
</body>

</html>