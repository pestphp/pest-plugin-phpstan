<?php

declare(strict_types=1);

use Pest\PHPStan\Type\Pest\PestDatasetResultCacheMetaExtension;
use Pest\PHPStan\Type\Pest\PestFileDiscoverer;

test('dataset file changes additions and removals invalidate the result cache', function (): void {
    $directory = sys_get_temp_dir().'/pest-dataset-cache-'.bin2hex(random_bytes(8));
    mkdir($directory, 0700);
    mkdir($directory.'/Datasets');
    file_put_contents($directory.'/Pest.php', '<?php');
    file_put_contents($directory.'/Datasets.php', "<?php dataset('first', [1]);");

    try {
        $initial = new PestDatasetResultCacheMetaExtension(new PestFileDiscoverer([], '', [$directory]))->getHash();
        file_put_contents($directory.'/Datasets.php', "<?php dataset('second', [2]);");
        $changed = new PestDatasetResultCacheMetaExtension(new PestFileDiscoverer([], '', [$directory]))->getHash();
        file_put_contents($directory.'/Datasets/Added.php', "<?php dataset('third', [3]);");
        $added = new PestDatasetResultCacheMetaExtension(new PestFileDiscoverer([], '', [$directory]))->getHash();
        unlink($directory.'/Datasets/Added.php');
        $removed = new PestDatasetResultCacheMetaExtension(new PestFileDiscoverer([], '', [$directory]))->getHash();

        expect($changed)->not->toBe($initial)
            ->and($added)->not->toBe($changed)
            ->and($removed)->toBe($changed);
    } finally {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            if ($file->isDir()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }

        rmdir($directory);
    }
});

test('the dataset result cache metadata does not depend on where the project is checked out', function (): void {
    $parent = sys_get_temp_dir().'/pest-dataset-cache-'.bin2hex(random_bytes(8));
    $hashes = [];

    try {
        foreach (['first', 'second'] as $checkout) {
            $root = $parent.'/'.$checkout;
            mkdir($root.'/tests/Datasets', 0700, true);
            file_put_contents($root.'/composer.json', '{}');
            file_put_contents($root.'/tests/Pest.php', '<?php');
            file_put_contents($root.'/tests/Datasets/Numbers.php', "<?php dataset('numbers', [1]);");

            $hashes[] = new PestDatasetResultCacheMetaExtension(new PestFileDiscoverer([$root.'/tests'], $root))->getHash();
        }

        expect($hashes[0])->toBe($hashes[1]);
    } finally {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($parent, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            if ($file->isDir()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }

        rmdir($parent);
    }
});

test('the dataset result cache metadata ordering does not depend on where the project is checked out', function (): void {
    $parent = sys_get_temp_dir().'/pest-dataset-cache-'.bin2hex(random_bytes(8));
    $hashes = [];

    try {
        mkdir($parent.'/shared/Datasets', 0700, true);
        file_put_contents($parent.'/shared/Pest.php', '<?php');
        file_put_contents($parent.'/shared/Datasets/Shared.php', "<?php dataset('shared', [1]);");

        foreach (['a', 'z'] as $checkout) {
            $root = $parent.'/'.$checkout;
            mkdir($root.'/tests/Datasets', 0700, true);
            file_put_contents($root.'/composer.json', '{}');
            file_put_contents($root.'/tests/Pest.php', '<?php');
            file_put_contents($root.'/tests/Datasets/Numbers.php', "<?php dataset('numbers', [1]);");

            $hashes[] = new PestDatasetResultCacheMetaExtension(new PestFileDiscoverer([$root.'/tests', $parent.'/shared'], $root))->getHash();
        }

        expect($hashes[0])->toBe($hashes[1]);
    } finally {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($parent, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            if ($file->isDir()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }

        rmdir($parent);
    }
});
