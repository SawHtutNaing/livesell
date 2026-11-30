<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (App\Support\HouseholdDemoData::catalog() as $sample) {
    $context = stream_context_create(['http' => [
        'timeout' => 30, 'follow_location' => 0,
        'header' => "User-Agent: SmartWearHouseholdDemo/1.0 (https://github.com/SawHtutNaing/livesell)\r\n",
    ]]);
    $stream = @fopen($sample['image_url'], 'rb', false, $context);
    if (! $stream) {
        fwrite(STDERR, $sample['code']." download failed\n");
        exit(1);
    }
    $bytes = stream_get_contents($stream, App\Support\Vision\VisionClient::MAX_BYTES + 1);
    fclose($stream);
    App\Support\HouseholdDemoPhotos::validateImage($bytes);
    $original = imagecreatefromstring($bytes);
    $scale = min(1, 512 / max(imagesx($original), imagesy($original)));
    $w = (int) round(imagesx($original) * $scale);
    $h = (int) round(imagesy($original) * $scale);
    $image = imagecreatetruecolor($w, $h);
    imagecopyresampled($image, $original, 0, 0, 0, 0, $w, $h, imagesx($original), imagesy($original));
    $gray = [];
    $brightness = 0;
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $rgb = imagecolorat($image, $x, $y);
            $value = 0.299 * (($rgb >> 16) & 255) + 0.587 * (($rgb >> 8) & 255) + 0.114 * ($rgb & 255);
            $gray[] = $value;
            $brightness += $value;
        }
    }
    $brightness /= $w * $h;
    $sum = $squares = $n = 0;
    for ($y = 1; $y < $h - 1; $y++) {
        for ($x = 1; $x < $w - 1; $x++) {
            $i = $y * $w + $x;
            $lap = $gray[$i - $w] + $gray[$i + $w] + $gray[$i - 1] + $gray[$i + 1] - 4 * $gray[$i];
            $sum += $lap;
            $squares += $lap * $lap;
            $n++;
        }
    }
    $sharpness = $squares / $n - ($sum / $n) ** 2;
    echo $sample['code'].' JPEG '.strlen($bytes).' bytes; brightness='.round($brightness, 1)
        .'; sharpness='.round($sharpness, 1)."\n";
    if ($brightness < 40 || $sharpness < 60) {
        fwrite(STDERR, "Choose a clearer or brighter demo photo.\n");
        exit(1);
    }
    imagedestroy($original);
    imagedestroy($image);
}
