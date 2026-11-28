<?php

/**
 * Base test case for integration tests, which provides access to all the
 * WordPress testing goodies, such as factories and proper cleanup.
 *
 * @license MIT
 */

declare(strict_types=1);

namespace Attributes\Wp\FastEndpoints\Depends\Tests\Integration;

use ReflectionClass;
use WP_UnitTestCase;

/*
 * The WordPress PHPUnit test suite is only available when running inside
 * the wp-env test environment, which boots it before loading the tests.
 */
if (! class_exists('WP_UnitTestCase')) {
    return;
}

/**
 * Base test case for integration tests, which makes both the WordPress test
 * factories and the database cleanup between tests available.
 */
abstract class TestCase extends WP_UnitTestCase
{
    /**
     * PHPUnit 10+ compatible replacement for the WordPress test suite's own
     * expectDeprecated(), which relies on PHPUnit APIs removed in PHPUnit 10
     * (PHPUnit\Util\Test::parseTestMethodAnnotations()). Mirrors the
     * implementation used by the WordPress trunk test suite.
     */
    public function expectDeprecated()
    {
        $method_name = method_exists($this, 'name') ? $this->name() : $this->getName(false);
        $class = new ReflectionClass($this);
        $reflectors = [
            'class' => [...array_values($class->getTraits()), $class],
            'method' => [$class->getMethod($method_name)],
        ];
        $annotations = ['class' => [], 'method' => []];

        foreach ($reflectors as $depth => $depth_reflectors) {
            foreach ($depth_reflectors as $reflector) {
                $docblock = substr((string) $reflector->getDocComment(), 3, -2);
                $doc_annotations = [];

                if (preg_match_all(
                    '/@([A-Za-z_-]+)(?:[ \t]+(.*?))?[ \t]*\r?$/m',
                    $docblock,
                    $matches,
                    PREG_SET_ORDER,
                )) {
                    foreach ($matches as $match) {
                        if (in_array($match[1], ['expectedDeprecated', 'expectedIncorrectUsage'], true)) {
                            $doc_annotations[$match[1]][] = $match[2] ?? '';
                        }
                    }
                }

                $annotations[$depth] = array_merge($annotations[$depth], $doc_annotations);
            }
        }

        foreach (['class', 'method'] as $depth) {
            if (! empty($annotations[$depth]['expectedDeprecated'])) {
                $this->expected_deprecated = array_merge(
                    $this->expected_deprecated,
                    $annotations[$depth]['expectedDeprecated'],
                );
            }

            if (! empty($annotations[$depth]['expectedIncorrectUsage'])) {
                $this->expected_doing_it_wrong = array_merge(
                    $this->expected_doing_it_wrong,
                    $annotations[$depth]['expectedIncorrectUsage'],
                );
            }
        }

        add_action('deprecated_function_run', [$this, 'deprecated_function_run'], 10, 3);
        add_action('deprecated_argument_run', [$this, 'deprecated_function_run'], 10, 3);
        add_action('deprecated_class_run', [$this, 'deprecated_function_run'], 10, 3);
        add_action('deprecated_file_included', [$this, 'deprecated_function_run'], 10, 4);
        add_action('deprecated_hook_run', [$this, 'deprecated_function_run'], 10, 4);
        add_action('doing_it_wrong_run', [$this, 'doing_it_wrong_run'], 10, 3);
        add_action('deprecated_function_trigger_error', '__return_false');
        add_action('deprecated_argument_trigger_error', '__return_false');
        add_action('deprecated_class_trigger_error', '__return_false');
        add_action('deprecated_file_trigger_error', '__return_false');
        add_action('deprecated_hook_trigger_error', '__return_false');
        add_action('doing_it_wrong_trigger_error', '__return_false');
    }
}
