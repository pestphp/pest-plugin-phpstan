<?php

declare(strict_types=1);

namespace Pest\PHPStan\Type\Pest;

use PHPStan\Analyser\ResultCache\ResultCacheMetaExtension;

final class PestDatasetResultCacheMetaExtension implements ResultCacheMetaExtension
{
    public function __construct(
        private readonly PestFileDiscoverer $fileDiscoverer,
    ) {}

    public function getKey(): string
    {
        return 'pest.dataset-files';
    }

    public function getHash(): string
    {
        $dependencies = [];

        foreach ($this->fileDiscoverer->sortByRelativePath($this->fileDiscoverer->discoverDatasetFiles()) as $relativePath => $file) {
            $dependencies[] = $relativePath;
            $fileHash = hash_file('sha256', $file);
            $dependencies[] = $fileHash === false ? 'unreadable' : $fileHash;
        }

        return hash('sha256', implode("\0", $dependencies));
    }
}
