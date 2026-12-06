<?php

declare(strict_types=1);

namespace Pest\PHPStan\Rules;

use Pest\PHPStan\Analysis\Registration\PestTestRegistrationCertainty;
use Pest\PHPStan\Analysis\Registration\PestTestRegistrationCompleteness;
use Pest\PHPStan\Analysis\Registration\PestTestRegistrationDiscoverer;
use Pest\PHPStan\Diagnostics\PestDiagnosticIdentifiers;
use Pest\Support\Str;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<FileNode>
 */
final class MissingTestDependencyRule implements Rule
{
    public function __construct(
        private readonly PestTestRegistrationDiscoverer $registrationDiscoverer,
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
        $discovery = $this->registrationDiscoverer->discoverNodes($node->getNodes(), $scope->getFile());

        if ($discovery->completeness !== PestTestRegistrationCompleteness::Complete) {
            return [];
        }

        foreach ($discovery->registrations as $registration) {
            if ($registration->hasDatasetProvider) {
                return [];
            }
        }

        $testNames = [];

        foreach ($discovery->registrations as $registration) {
            if ($registration->name === null) {
                continue;
            }

            $testNames[$this->methodName($registration->name)] = true;
        }

        $errors = [];

        foreach ($discovery->registrations as $registration) {
            if ($registration->certainty !== PestTestRegistrationCertainty::Known) {
                continue;
            }

            foreach ($registration->dependencyReferences as $reference) {
                if (isset($testNames[$this->methodName($reference->name)])) {
                    continue;
                }

                $errors[] = RuleErrorBuilder::message(
                    sprintf('A test named [%s] does not exist.', $reference->name),
                )
                    ->identifier(PestDiagnosticIdentifiers::TEST_DEPENDENCY_NOT_FOUND)
                    ->line($reference->line)
                    ->build();
            }
        }

        return $errors;
    }

    private function methodName(string $description): string
    {
        return mb_strtolower(Str::evaluable($description));
    }
}
