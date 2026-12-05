<?php

declare(strict_types=1);

namespace Pest\PHPStan\Rules;

use Pest\PHPStan\Analysis\Registration\PestTestRegistrationCertainty;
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
final class DuplicateTestDescriptionRule implements Rule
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
        $errors = [];
        $seen = [];

        foreach ($this->registrationDiscoverer->discoverNodes($node->getNodes(), $scope->getFile())->registrations as $registration) {
            if ($registration->certainty !== PestTestRegistrationCertainty::Known) {
                continue;
            }

            if ($registration->name === null) {
                continue;
            }

            if (isset($seen[$registration->name])) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf("A test with the description '%s' already exists in this file.", $registration->name)
                )
                    ->identifier(PestDiagnosticIdentifiers::TEST_DUPLICATE_DESCRIPTION)
                    ->line($registration->line)
                    ->build();

                continue;
            }

            $seen[$registration->name] = true;
        }

        return $errors;
    }
}
