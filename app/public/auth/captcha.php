<?php
session_start();
// Cryptographically random 6-character code (str_shuffle is not a secure
// random source) with noise so OCR cannot trivially read it.
$captcha_chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890abcdefghijklmnopqrstuvwxyz';
$captcha_num = '';
for ($i = 0; $i < 6; $i++) {
    $captcha_num .= $captcha_chars[random_int(0, strlen($captcha_chars) - 1)];
}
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

// Noise: a few random arcs and dots so automated OCR cannot cleanly
// segment the glyphs (imagecolorallocate after fill keeps them black/gray).
for ( $i = 0; $i < 4; $i++ ) {
    imagesetthickness( $canvas, 2 );
    imagearc(
        $canvas,
        random_int( 0, 200 ),
        random_int( 0, 100 ),
        random_int( 40, 160 ),
        random_int( 20, 90 ),
        random_int( 0, 180 ),
        random_int( 180, 360 ),
        imagecolorallocate( $canvas, random_int( 60, 160 ), random_int( 60, 160 ), random_int( 60, 160 ) )
    );
}
for ( $i = 0; $i < 120; $i++ ) {
    imagesetpixel( $canvas, random_int( 0, 199 ), random_int( 0, 99 ), imagecolorallocate( $canvas, random_int( 60, 180 ), random_int( 60, 180 ), random_int( 60, 180 ) ) );
}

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

// Draw each character with a random slight rotation so a template-based
// OCR read of the flat string does not work.
$per_char_width = ( $box[2] - $box[0] ) / strlen( $text );
for ( $ci = 0; $ci < strlen( $text ); $ci++ ) {
    imageTTFText(
        $canvas,
        $size,
        random_int( -18, 18 ),
        (int)( $x + $ci * $per_char_width ),
        $y,
        $black,
        TTF_DIR.TTF_FONTFILE,
        $text[$ci]
    );
}
//imageTTFText( $canvas, $size, 0, $x, $y, $black, $font, $text );
//imageTTFText( $canvas, 30, 0, 90, 60, $black, $font, $text );

// Make white transparent

imagecolortransparent ( $canvas, $white );

header("Content-type: image/png");
imagepng($canvas);
imagedestroy($canvas);
?>
