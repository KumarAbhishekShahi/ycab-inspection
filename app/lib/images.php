<?php
declare(strict_types=1);

/* F04: inspection photos. Files live under storage_path, never under the web root. */

const PHOTO_CATEGORIES = ['site', 'location', 'annotated']; // labels: options('photo_category')
const PHOTO_REQUIRED = ['site', 'location'];                // needed before final submit
const PHOTO_MAX_EDGE = 1600;
const PHOTO_MAX_BYTES = 600 * 1024;
const PHOTO_MAX_PIXELS = 40_000_000;                        // larger images could exhaust memory in GD

function photo_limit(): int
{
    return (int) config('max_photos_per_category', 15);
}

function photo_full_path(string $relative): string
{
    return rtrim((string) config('storage_path', APP_ROOT . '/storage'), '/') . '/' . $relative;
}

/**
 * Re-encodes an uploaded image as a JPEG without metadata (EXIF, GPS) under a random name.
 * Returns ['file_path', 'width', 'height', 'bytes'], or null if the file is not a usable image.
 */
function photo_store(string $source, int|string $folder): ?array
{
    $info = @getimagesize($source);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
        || $info[0] * $info[1] > PHOTO_MAX_PIXELS) {
        return null;
    }
    $image = @imagecreatefromstring((string) file_get_contents($source));
    if (!$image) {
        return null;
    }

    [$w, $h] = [imagesx($image), imagesy($image)];
    $scale = min(1, PHOTO_MAX_EDGE / max($w, $h));
    [$width, $height] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];
    $canvas = imagecreatetruecolor($width, $height);
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255)); // transparent PNGs -> white
    imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, $w, $h);

    foreach ([75, 65, 55, 45] as $quality) {
        ob_start();
        imagejpeg($canvas, null, $quality);
        $jpeg = (string) ob_get_clean();
        if (strlen($jpeg) <= PHOTO_MAX_BYTES) {
            break;
        }
    }

    $relative = 'photos/' . $folder . '/' . bin2hex(random_bytes(16)) . '.jpg';
    $path = photo_full_path($relative);
    if (!is_dir(dirname($path)) && !@mkdir(dirname($path), 0750, true) && !is_dir(dirname($path))) {
        throw new RuntimeException('Cannot create the photo folder.');
    }
    if (file_put_contents($path, $jpeg) !== strlen($jpeg)) {
        @unlink($path);
        throw new RuntimeException('Cannot save the photo.');
    }
    return ['file_path' => $relative, 'width' => $width, 'height' => $height, 'bytes' => strlen($jpeg)];
}

/** category => rows, in upload order. */
function photos_load(int $inspectionId): array
{
    $photos = array_fill_keys(PHOTO_CATEGORIES, []);
    $stmt = db()->prepare('SELECT id, category, unit_no, caption FROM photos WHERE inspection_id = ? ORDER BY sort, id');
    $stmt->execute([$inspectionId]);
    foreach ($stmt as $photo) {
        $photos[$photo['category']][] = $photo;
    }
    return $photos;
}

/** Labels of the categories that still block final submit (F05 calls this). */
function photos_missing(int $inspectionId): array
{
    // CR-0002: a remote inspection has only the customer's photos, so no engineer photos are required.
    $stmt = db()->prepare('SELECT source FROM inspections WHERE id = ?');
    $stmt->execute([$inspectionId]);
    if ($stmt->fetchColumn() === 'remote') {
        return [];
    }
    $photos = photos_load($inspectionId);
    $missing = [];
    foreach (PHOTO_REQUIRED as $category) {
        if (!$photos[$category]) {
            $missing[] = option_label('photo_category', $category);
        }
    }
    return $missing;
}
