<?php
declare(strict_types=1);
/**
 * Creates responsive copies of an image so the browser can pick a sharp one for every screen (V18.10).
 *
 *   php scripts/make-image-variants.php                 -> assets/images/atacjl-grp.jpg
 *   php scripts/make-image-variants.php other-file.jpg  -> assets/images/other-file.jpg
 *
 * Output: <name>-640.jpg, <name>-1280.jpg, <name>-1920.jpg next to the original. A size is skipped when the
 * original is not wider than that size, because enlarging a small photo only makes it blurry.
 * Needs the PHP GD extension. The original file is never modified.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!extension_loaded('gd')) { fwrite(STDERR, "The GD extension is not available on this PHP installation.\n"); exit(2); }

$dir = dirname(__DIR__) . '/assets/images';
$file = basename($argv[1] ?? 'atacjl-grp.jpg');
$path = $dir . '/' . $file;
$info = is_file($path) ? @getimagesize($path) : false;
if ($info === false) { fwrite(STDERR, "Cannot read $path\n"); exit(2); }
[$width, $height, $type] = $info;

$source = match ($type) {
    IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
    IMAGETYPE_PNG => @imagecreatefrompng($path),
    IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
    default => false,
};
if (!$source) { fwrite(STDERR, "Unsupported or corrupt image type.\n"); exit(2); }

$base = pathinfo($file, PATHINFO_FILENAME);
$made = 0;
foreach ([640, 1280, 1920] as $target) {
    if ($target >= $width) { echo "skip {$target}w (original is only {$width}px wide)\n"; continue; }
    $targetHeight = (int)round($height * $target / $width);
    $copy = imagecreatetruecolor($target, $targetHeight);
    imagecopyresampled($copy, $source, 0, 0, 0, 0, $target, $targetHeight, $width, $height);
    imageinterlace($copy, true);
    $out = $dir . '/' . $base . '-' . $target . '.jpg';
    if (imagejpeg($copy, $out, 82)) { echo "wrote " . basename($out) . " ({$target}x{$targetHeight})\n"; $made++; }
    imagedestroy($copy);
}
imagedestroy($source);
echo "Original: {$width}x{$height}. Created $made file(s).\n";
if ($width < 1280) echo "WARNING: the original is small. On large or high-DPI screens it will look soft; upload a wider original (1920px or more) and run this script again.\n";
if ($made < 2) echo "The page only uses responsive copies when at least two exist.\n";
exit($made > 0 ? 0 : 1);
