<?php
// Images are served only from this website, with no third-party requests.
function coffeePhoto(string $name, string $alt, string $class, bool $lazy = true): void {
    $stem = pathinfo(basename($name), PATHINFO_FILENAME);
    $src = '';
    if (preg_match('/^[a-zA-Z0-9_-]+$/D', $stem)) {
        foreach (['jpg', 'webp', 'png', 'jpeg'] as $ext) {
            $file = $stem . '.' . $ext;
            if (is_file(__DIR__ . '/../assets/images/' . $file)) {
                $src = 'assets/images/' . $file;
                break;
            }
        }
    }
    if ($src === '') {
        echo '<div class="' . e($class) . ' local-photo-missing" role="img" aria-label="' . e($alt) . '">Photo not installed</div>';
        return;
    }
    echo '<img class="' . e($class) . '" src="' . e($src) . '" alt="' . e($alt) . '"' . ($lazy ? ' loading="lazy"' : '') . ' decoding="async">';
}
