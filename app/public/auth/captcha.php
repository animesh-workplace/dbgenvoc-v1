<?php
session_start();
$captcha_num = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890abcdefghijklmnopqrstuvwxyz';
$captcha_num = substr(str_shuffle($captcha_num), 0, 6);
$_SESSION["code"] = $captcha_num;
//echo exec('whoami');
// Change this defines to where Your fonts are stored

DEFINE("TTF_DIR", dirname(__DIR__) . "/assets/fonts/");

// Change this define to a font file that You know that You have

DEFINE("TTF_FONTFILE","BRADHITC.TTF");

// Create the canvas

$canvas = imagecreate( 200, 100 );

// Define the colours to use

$black = imagecolorallocate( $canvas, 0, 0, 0 );

$white = imagecolorallocate( $canvas, 255, 255, 255 );

// Create a rectangle and fill it white

imagefilledrectangle( $canvas, 0, 0, 200, 100, $white );

// The path to the font

//$font = "verdana.ttf";
//$font = "BRADHITC.TTF";
//$font = "FRSCRIPT.TTF";

// The text to use

//$text = "House";
$text=$_SESSION["code"];

// The font size

$size = "30";

// Set the path to the image to watermark

$input_image = "sample.png";

// Calculate the size of the text

// If php has been setup without ttf support this will not work.

$box = imagettfbbox( $size, 0,  TTF_DIR.TTF_FONTFILE, $text );
//$box = imagettfbbox( $size, 0, $font, $text );

$x = (200 - ($box[2] - $box[0])) / 2;

$y = (100 - ($box[1] - $box[7])) / 2;

$y -= $box[7];

// Add the text to the image

imageTTFText( $canvas, $size, 0, $x, $y, $black, TTF_DIR.TTF_FONTFILE, $text );
//imageTTFText( $canvas, $size, 0, $x, $y, $black, $font, $text );
//imageTTFText( $canvas, 30, 0, 90, 60, $black, $font, $text );

// Make white transparent

imagecolortransparent ( $canvas, $white );

header("Content-type: image/png");
imagepng($canvas);
imagedestroy($canvas);
?>
