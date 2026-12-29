<?php

declare(strict_types=1);

namespace Smile\GdprDump\Tests\Unit\Config\Loader;

use Smile\GdprDump\Config\Loader\ExtendsPatternScanner;
use Smile\GdprDump\Config\Loader\ExtendsResolver;
use Smile\GdprDump\Config\Loader\FileLocator;
use Smile\GdprDump\Config\Loader\FileNotFoundException;
use Smile\GdprDump\Config\Loader\InvalidExtendsException;
use Smile\GdprDump\Tests\Unit\TestCase;

final class ExtendsResolverTest extends TestCase
{
    private ExtendsResolver $resolver;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        $fileLocator = new FileLocator($this->getResource('config/templates'));
        $this->resolver = new ExtendsResolver($fileLocator, new ExtendsPatternScanner());
    }

    /**
     * Test resolving a pattern entry to sorted configuration files.
     */
    public function testResolvePattern(): void
    {
        $configFile = $this->getResource('config/templates/extends_pattern/child.yaml');

        $paths = $this->resolver->resolve(
            [
                [
                    'path' => 'modules',
                    'pattern' => '^[^/]+/[^/]+/gdpr\.yaml$',
                ],
            ],
            $configFile
        );

        $this->assertCount(2, $paths);
        $this->assertStringEndsWith('Acme/Foo/gdpr.yaml', $paths[0]);
        $this->assertStringEndsWith('Zebra/Bar/gdpr.yaml', $paths[1]);
    }

    /**
     * Test that a pattern with no matches returns an empty list.
     */
    public function testResolvePatternWithNoMatches(): void
    {
        $configFile = $this->getResource('config/templates/extends_pattern/no_matches.yaml');

        $paths = $this->resolver->resolve(
            [
                [
                    'path' => 'modules',
                    'pattern' => '^nomatch/gdpr\.yaml$',
                ],
            ],
            $configFile
        );

        $this->assertSame([], $paths);
    }

    /**
     * Test that string entries are still resolved through the file locator.
     */
    public function testResolveStringEntry(): void
    {
        $configFile = $this->getResource('config/templates/test.yaml');

        $paths = $this->resolver->resolve('test_parent.yaml', $configFile);

        $this->assertCount(1, $paths);
        $this->assertStringEndsWith('test_parent.yaml', $paths[0]);
    }

    /**
     * Assert that an invalid regex triggers an exception.
     */
    public function testInvalidRegex(): void
    {
        $configFile = $this->getResource('config/templates/extends_pattern/invalid_regex.yaml');

        $this->expectException(InvalidExtendsException::class);
        $this->resolver->resolve(
            [
                [
                    'path' => 'modules',
                    'pattern' => '[invalid',
                ],
            ],
            $configFile
        );
    }

    /**
     * Assert that a malformed pattern entry triggers an exception.
     */
    public function testMalformedEntry(): void
    {
        $configFile = $this->getResource('config/templates/extends_pattern/malformed_entry.yaml');

        $this->expectException(InvalidExtendsException::class);
        $this->resolver->resolve([['path' => 'modules']], $configFile);
    }

    /**
     * Assert that a missing directory triggers an exception.
     */
    public function testMissingDirectory(): void
    {
        $configFile = $this->getResource('config/templates/extends_pattern/missing_directory.yaml');

        $this->expectException(FileNotFoundException::class);
        $this->resolver->resolve(
            [
                [
                    'path' => 'not_a_directory',
                    'pattern' => '.*',
                ],
            ],
            $configFile
        );
    }
}
