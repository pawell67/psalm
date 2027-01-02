<?php

declare(strict_types=1);

namespace Psalm\Tests\FileManipulation;

use Override;
use Psalm\Tests\TestConfig;

final class RedundantCastManipulationTest extends FileManipulationTestCase
{
    /**
     * @psalm-pure
     */
    #[Override]
    public static function providerValidCodeParse(): array
    {
        return [
            'RemoveRedundantCast' => [
                'input' => '<?php
                    $test = 1;
                    (int)$test;
                ',
                'output' => '<?php
                    $test = 1;
                    $test;
                ',
                'php_version' => '5.6',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'dontRemoveRedundantCastSuppressedInTheDocblock' => [
                'input' => '<?php
                    /** @psalm-suppress RedundantCast */
                    function f(int $test): int {
                        return (int)$test;
                    }
                ',
                'output' => '<?php
                    /** @psalm-suppress RedundantCast */
                    function f(int $test): int {
                        return (int)$test;
                    }
                ',
                'php_version' => '5.6',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'dontRemoveRedundantCastSuppressedByTheConfig' => [
                'input' => '<?php
                    $test = 1;
                    (int)$test;
                ',
                'output' => '<?php
                    $test = 1;
                    (int)$test;
                ',
                'php_version' => '5.6',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
                'allow_backwards_incompatible_changes' => true,
                'other_files' => [],
                'configure' => static function (TestConfig $config): void {
                    $config->setAdvancedErrorLevel('RedundantCast', [
                        ['type' => TestConfig::REPORT_SUPPRESS, 'directory' => [['name' => 'src']]],
                    ]);
                },
            ],
            'RemoveRedundantCastOfParenthesizedOperand' => [
                'input' => '<?php
                    function a(string $first, string $last): string {
                        return (string) ($first . " " . $last);
                    }
                ',
                'output' => '<?php
                    function a(string $first, string $last): string {
                        return ($first . " " . $last);
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'RemoveRedundantCastOfParenthesizedOperandWithoutSpace' => [
                'input' => '<?php
                    function a(bool $a, bool $b): bool {
                        return (bool)($a && $b);
                    }
                ',
                'output' => '<?php
                    function a(bool $a, bool $b): bool {
                        return ($a && $b);
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'RemoveRedundantCastWithSpacesInsideParentheses' => [
                'input' => '<?php
                    function a(int $i): int {
                        return ( int )   ($i);
                    }
                ',
                'output' => '<?php
                    function a(int $i): int {
                        return ($i);
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'RemoveNestedRedundantCasts' => [
                'input' => '<?php
                    function a(int $i): int {
                        return (int) (int) $i;
                    }
                ',
                'output' => '<?php
                    function a(int $i): int {
                        return $i;
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'removeRedundantCastAfterReturnWithoutSpace' => [
                'input' => '<?php
                    function reversed(): string {
                        return(string)strrev("ab");
                    }
                ',
                'output' => '<?php
                    function reversed(): string {
                        return strrev("ab");
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'removeRedundantCastAfterKeywordsWithoutSpace' => [
                'input' => '<?php
                    function makeObj(): stdClass {
                        return new stdClass();
                    }
                    function é(): string {
                        return "a";
                    }
                    function f(int $x, bool $flag): Generator {
                        echo(string)strrev("ab");
                        print(string)\strrev("ab");
                        switch ($x) {
                            case(int)1:
                                break;
                        }
                        if ($flag) {
                        } else(int)strlen("a");
                        $flag and(bool)is_int(1);
                        $_o = clone(object)makeObj();
                        yield(string)é();
                    }
                ',
                'output' => '<?php
                    function makeObj(): stdClass {
                        return new stdClass();
                    }
                    function é(): string {
                        return "a";
                    }
                    function f(int $x, bool $flag): Generator {
                        echo strrev("ab");
                        print \strrev("ab");
                        switch ($x) {
                            case 1:
                                break;
                        }
                        if ($flag) {
                        } else strlen("a");
                        $flag and is_int(1);
                        $_o = clone makeObj();
                        yield é();
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'removeRedundantCastBetweenSignsWithoutSpace' => [
                'input' => '<?php
                    function f(): array {
                        $b = 2;
                        return [
                            5-(int)-$b,
                            -(int)-$b,
                            5+(int)+$b,
                            +(int)+$b,
                            5+(int)++$b,
                            5-(int)--$b,
                        ];
                    }
                ',
                'output' => '<?php
                    function f(): array {
                        $b = 2;
                        return [
                            5- -$b,
                            - -$b,
                            5+ +$b,
                            + +$b,
                            5+ ++$b,
                            5- --$b,
                        ];
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'removeRedundantCastBetweenOperatorsAndTokensWithoutSpace' => [
                'input' => '<?php
                    function f(string $s, int $a, int $b): array {
                        return [
                            $s.(int)1,
                            $s.(float)1.5,
                            $a/(int)/* c */$b,
                            $a/(int)// c
                                $b,
                            $s<(string)<<<EOT
a
EOT,
                        ];
                    }
                ',
                'output' => '<?php
                    function f(string $s, int $a, int $b): array {
                        return [
                            $s. 1,
                            $s. 1.5,
                            $a/ /* c */$b,
                            $a/ // c
                                $b,
                            $s< <<<EOT
a
EOT,
                        ];
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'removeNestedRedundantCastsWithoutSpace' => [
                'input' => '<?php
                    /** @param list<float> $xs */
                    function f(array $xs): array {
                        $b = 2;
                        $x = 2;
                        foreach ($xs as $v) {
                            $_ = 5-(int)(int)-$x;
                            $x = $v;
                        }
                        return [
                            (function (): string { return(string)(string)strrev("ab"); })(),
                            (function (): string { return(string) (string)strrev("ab"); })(),
                            5-(int)(int)-$b,
                            (function (): int { return(int)(string)strrev("ab"); })(),
                            (function (): string { return(string)(string)strlen("a"); })(),
                        ];
                    }
                ',
                'output' => '<?php
                    /** @param list<float> $xs */
                    function f(array $xs): array {
                        $b = 2;
                        $x = 2;
                        foreach ($xs as $v) {
                            $_ = 5-(int)-$x;
                            $x = $v;
                        }
                        return [
                            (function (): string { return strrev("ab"); })(),
                            (function (): string { return strrev("ab"); })(),
                            5- -$b,
                            (function (): int { return(int)strrev("ab"); })(),
                            (function (): string { return(string)strlen("a"); })(),
                        ];
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'removeRedundantCastWithoutSpaceWhenTokensDoNotMerge' => [
                'input' => '<?php
                    function f(string $s, int $x): array {
                        $b = 2;
                        return [
                            (function (): string { return (string)strrev("ab"); })(),
                            5 - (int)-$b,
                            (function () use ($s): string { return(string)$s; })(),
                            (function () use ($s): string { return(string)($s); })(),
                            (function (): string { return(string)"ab"; })(),
                            $s.(float).5,
                            /* a */(int)/* b */$x,
                        ];
                    }
                ',
                'output' => '<?php
                    function f(string $s, int $x): array {
                        $b = 2;
                        return [
                            (function (): string { return strrev("ab"); })(),
                            5 - -$b,
                            (function () use ($s): string { return$s; })(),
                            (function () use ($s): string { return($s); })(),
                            (function (): string { return"ab"; })(),
                            $s..5,
                            /* a *//* b */$x,
                        ];
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'keepCastALaterLoopPassNeeds' => [
                'input' => '<?php
                    /** @param list<string> $xs */
                    function f(array $xs): void {
                        $x = 0;
                        foreach ($xs as $v) {
                            echo (int) $x;
                            $x = $v;
                        }
                    }
                ',
                'output' => '<?php
                    /** @param list<string> $xs */
                    function f(array $xs): void {
                        $x = 0;
                        foreach ($xs as $v) {
                            echo (int) $x;
                            $x = $v;
                        }
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'keepStringCastALaterLoopPassNeeds' => [
                'input' => '<?php
                    /** @param list<int> $xs */
                    function f(array $xs): void {
                        $x = "";
                        foreach ($xs as $v) {
                            echo (string) $x;
                            $x = $v;
                        }
                    }
                ',
                'output' => '<?php
                    /** @param list<int> $xs */
                    function f(array $xs): void {
                        $x = "";
                        foreach ($xs as $v) {
                            echo (string) $x;
                            $x = $v;
                        }
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'keepCastsOfOtherKindsALaterLoopPassNeeds' => [
                'input' => '<?php
                    /** @param list<int> $xs */
                    function f(array $xs): void {
                        $f = 1.5;
                        $b = true;
                        $o = new stdClass();
                        $a = [];
                        foreach ($xs as $v) {
                            var_dump((float) $f, (bool) $b, (object) $o, (array) $a);
                            $f = $v;
                            $b = $v;
                            $o = $v;
                            $a = $v;
                        }
                    }
                ',
                'output' => '<?php
                    /** @param list<int> $xs */
                    function f(array $xs): void {
                        $f = 1.5;
                        $b = true;
                        $o = new stdClass();
                        $a = [];
                        foreach ($xs as $v) {
                            var_dump((float) $f, (bool) $b, (object) $o, (array) $a);
                            $f = $v;
                            $b = $v;
                            $o = $v;
                            $a = $v;
                        }
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCast'],
                'safe_types' => true,
            ],
            'RemoveRedundantCastGivenDocblockType' => [
                'input' => '<?php
                    /** @param int $test */
                    function a($test){
                        (int)$test;
                    }

                ',
                'output' => '<?php
                    /** @param int $test */
                    function a($test){
                        $test;
                    }

                ',
                'php_version' => '5.6',
                'issues_to_fix' => ['RedundantCastGivenDocblockType'],
                'safe_types' => true,
            ],
            'keepCastGivenDocblockTypeALaterLoopPassNeeds' => [
                'input' => '<?php
                    /**
                     * @param int $start
                     * @param list<string> $xs
                     */
                    function f($start, array $xs): void {
                        $x = $start;
                        foreach ($xs as $v) {
                            echo (int) $x;
                            $x = $v;
                        }
                    }
                ',
                'output' => '<?php
                    /**
                     * @param int $start
                     * @param list<string> $xs
                     */
                    function f($start, array $xs): void {
                        $x = $start;
                        foreach ($xs as $v) {
                            echo (int) $x;
                            $x = $v;
                        }
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCastGivenDocblockType'],
                'safe_types' => true,
            ],
            'keepObjectCastOfATemplateThatMayNotBeAnObject' => [
                'input' => '<?php
                    /**
                     * @template T of object|int
                     * @param T $value
                     */
                    function f($value): object {
                        return (object) $value;
                    }
                ',
                'output' => '<?php
                    /**
                     * @template T of object|int
                     * @param T $value
                     */
                    function f($value): object {
                        return (object) $value;
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCastGivenDocblockType'],
                'safe_types' => true,
            ],
            'dontRemoveRedundantCastGivenDocblockTypeSuppressedByTheConfig' => [
                'input' => '<?php
                    /** @param int $test */
                    function a($test){
                        (int)$test;
                    }

                ',
                'output' => '<?php
                    /** @param int $test */
                    function a($test){
                        (int)$test;
                    }

                ',
                'php_version' => '5.6',
                'issues_to_fix' => ['RedundantCastGivenDocblockType'],
                'safe_types' => true,
                'allow_backwards_incompatible_changes' => true,
                'other_files' => [],
                'configure' => static function (TestConfig $config): void {
                    $config->setAdvancedErrorLevel('RedundantCastGivenDocblockType', [
                        ['type' => TestConfig::REPORT_SUPPRESS, 'directory' => [['name' => 'src']]],
                    ]);
                },
            ],
            'removeRedundantCastGivenDocblockTypeWithoutSpace' => [
                'input' => '<?php
                    /** @return string */
                    function docblockStr() {
                        return "ab";
                    }
                    function reversed(): string {
                        return(string)docblockStr();
                    }
                ',
                'output' => '<?php
                    /** @return string */
                    function docblockStr() {
                        return "ab";
                    }
                    function reversed(): string {
                        return docblockStr();
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCastGivenDocblockType'],
                'safe_types' => true,
            ],
            'RemoveRedundantCastGivenDocblockTypeOfParenthesizedOperand' => [
                'input' => '<?php
                    /** @param int $test */
                    function a($test) {
                        return (int) ($test);
                    }
                ',
                'output' => '<?php
                    /** @param int $test */
                    function a($test) {
                        return ($test);
                    }
                ',
                'php_version' => '8.0',
                'issues_to_fix' => ['RedundantCastGivenDocblockType'],
                'safe_types' => true,
            ],
        ];
    }
}
