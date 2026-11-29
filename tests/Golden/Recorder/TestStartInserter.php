<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden\Recorder;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\MagicConst\Function_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\NodeVisitorAbstract;

/**
 * Makes each test method start its golden case, with GoldenRecorder::begin(self::class, __FUNCTION__, data set).
 *
 * The helper is public static: Rector makes a private static method that an instance method calls non-static,
 * and Phan then asks for a private method that does not use $this to be static.
 */
final class TestStartInserter extends NodeVisitorAbstract
{
    /**
     * Inserts the begin() call as the first statement of a #[Test] method.
     */
    #[Override]
    public function enterNode(Node $node): ?Node
    {
        if (!$node instanceof ClassMethod) {
            return null;
        }

        $statements = $node->stmts;
        $isTest = self::hasAttribute($node, 'Test');
        if ($statements === null || !$isTest) {
            return null;
        }

        $hasDataSet = self::hasAttribute($node, 'DataProvider');
        $dataSet = $hasDataSet ? new MethodCall(new Variable('this'), 'dataName') : new ConstFetch(new Name('null'));
        $begin = RecorderCall::call('begin', [
            new ClassConstFetch(new Name('self'), 'class'),
            new Function_(),
            $dataSet,
        ]);
        $node->stmts = [new Expression($begin), ...$statements];

        return $node;
    }

    /**
     * Checks whether the method has an attribute with the given short name.
     *
     * @mutation-free
     */
    public static function hasAttribute(ClassMethod $method, string $shortName): bool
    {
        foreach ($method->attrGroups as $attributeGroup) {
            foreach ($attributeGroup->attrs as $attribute) {
                $name = $attribute->name->getLast();
                if ($name === $shortName) {
                    return true;
                }
            }
        }

        return false;
    }
}
