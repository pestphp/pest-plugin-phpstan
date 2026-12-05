<?php

declare(strict_types=1);

namespace Pest\PHPStan\Rules;

use Pest\PHPStan\Analysis\Registration\PestDatasetDefinition;
use Pest\PHPStan\Analysis\Registration\PestDatasetDiscoverer;
use Pest\PHPStan\Analysis\Registration\PestTestRegistrationCertainty;
use Pest\PHPStan\Analysis\Registration\PestTestRegistrationCompleteness;
use Pest\PHPStan\Analysis\Registration\PestTestRegistrationDiscoverer;
use Pest\PHPStan\Diagnostics\PestDiagnosticIdentifiers;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<FileNode>
 */
final class MissingDatasetRule implements Rule
{
    public function __construct(
        private readonly PestTestRegistrationDiscoverer $registrationDiscoverer,
        private readonly PestDatasetDiscoverer $datasetDiscoverer,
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
        $registrations = $this->registrationDiscoverer->discoverNodes($node->getNodes(), $scope->getFile());

        if ($registrations->completeness !== PestTestRegistrationCompleteness::Complete) {
            return [];
        }

        $datasets = $this->datasetDiscoverer->discover($scope->getFile());

        if (! $datasets->complete) {
            return [];
        }

        $errors = [];

        foreach ($registrations->registrations as $registration) {
            if ($registration->certainty !== PestTestRegistrationCertainty::Known) {
                continue;
            }

            foreach ($registration->datasetReferences as $reference) {
                $exists = array_any($datasets->definitions, static fn (PestDatasetDefinition $definition): bool => $definition->name === $reference->name && str_starts_with($registration->filePath, $definition->scope));

                if ($exists) {
                    continue;
                }

                $errors[] = RuleErrorBuilder::message(
                    sprintf('A dataset named [%s] does not exist.', $reference->name)
                )
                    ->identifier(PestDiagnosticIdentifiers::DATASET_NOT_FOUND)
                    ->line($reference->line)
                    ->build();
            }
        }

        return $errors;
    }
}
