<?php

declare(strict_types=1);

namespace Tests\Type;

use FilesystemIterator;
use Pest\PHPStan\Type\Pest\PestConfigResultCacheMetaExtension;
use Pest\PHPStan\Type\Pest\PestFileDiscoverer;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

test('Pest config changes invalidate the result cache metadata', function (): void {
    $directory = sys_get_temp_dir().'/pest-config-cache-'.bin2hex(random_bytes(16));
    mkdir($directory, 0700);

    try {
        $config = $directory.'/Pest.php';
        file_put_contents($config, '<?php uses(FeatureCase::class)->in("Feature");');

        $extension = new PestConfigResultCacheMetaExtension(new PestFileDiscoverer([$directory]));
        $initialHash = $extension->getHash();

        file_put_contents($config, '<?php uses(UnitCase::class)->in("Unit");');
        $changedHash = $extension->getHash();

        mkdir($directory.'/Feature', 0700);
        $nestedConfig = $directory.'/Feature/Pest.php';
        file_put_contents($nestedConfig, '<?php uses(FeatureCase::class);');
        $addedHash = new PestConfigResultCacheMetaExtension(new PestFileDiscoverer([$directory]))->getHash();

        unlink($nestedConfig);
        $removedHash = new PestConfigResultCacheMetaExtension(new PestFileDiscoverer([$directory]))->getHash();

        expect($changedHash)->not->toBe($initialHash)
            ->and($addedHash)->not->toBe($changedHash)
            ->and($removedHash)->toBe($changedHash);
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
