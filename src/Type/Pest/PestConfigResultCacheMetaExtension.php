<?php

declare(strict_types=1);

namespace Pest\PHPStan\Type\Pest;

use PHPStan\Analyser\ResultCache\ResultCacheMetaExtension;

final class PestConfigResultCacheMetaExtension implements ResultCacheMetaExtension
{
    public function __construct(
        private readonly PestFileDiscoverer $fileDiscoverer,
    ) {}

    public function getKey(): string
    {
        return 'pest.config-files';
    }

    public function getHash(): string
    {
        $files = $this->fileDiscoverer->discoverPestFiles();
        sort($files);

        $dependencies = [];

        foreach ($files as $file) {
            $dependencies[] = $this->fileDiscoverer->relativeToRootDir($file);
            $fileHash = hash_file('sha256', $file);
            $dependencies[] = $fileHash === false ? 'unreadable' : $fileHash;
        }

        return hash('sha256', implode("\0", $dependencies));
    }
}
