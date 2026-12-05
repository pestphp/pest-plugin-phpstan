<?php

declare(strict_types=1);

namespace Pest\PHPStan\Rules;

use Pest\PHPStan\Analysis\Registration\PestDatasetDiscoverer;
use Pest\PHPStan\Diagnostics\PestDiagnosticIdentifiers;
use Pest\PHPStan\Type\Pest\PestFileDiscoverer;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<FileNode>
 */
final class DuplicateDatasetDefinitionRule implements Rule
{
    public function __construct(
        private readonly PestDatasetDiscoverer $datasetDiscoverer,
        private readonly PestFileDiscoverer $fileDiscoverer,
    ) {}

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $discovery = $this->datasetDiscoverer->discover($scope->getFile());

        if (! $discovery->complete) {
            return [];
        }

        $currentFile = $this->fileDiscoverer->normalizePath($scope->getFile());
        $errors = [];

        foreach ($discovery->duplicateDefinitions as $definition) {
            if ($definition->filePath !== $currentFile) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(
                sprintf('Dataset [%s] is declared more than once in this scope.', $definition->name)
            )
                ->identifier(PestDiagnosticIdentifiers::DATASET_DUPLICATE_DEFINITION)
                ->line($definition->line)
                ->build();
        }

        return $errors;
    }
}
