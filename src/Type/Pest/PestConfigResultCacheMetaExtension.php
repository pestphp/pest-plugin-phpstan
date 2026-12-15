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
        $dependencies = [];

        foreach ($this->fileDiscoverer->sortByRelativePath($this->fileDiscoverer->discoverPestFiles()) as $relativePath => $file) {
            $dependencies[] = $relativePath;
            $fileHash = hash_file('sha256', $file);
            $dependencies[] = $fileHash === false ? 'unreadable' : $fileHash;
        }

        return hash('sha256', implode("\0", $dependencies));
    }
}
