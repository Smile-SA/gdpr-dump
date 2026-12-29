<?php

declare(strict_types=1);

namespace Smile\GdprDump\Config\Loader;

final class ExtendsPatternScanner
{
    /**
     * Find configuration files under a directory whose relative path matches a regex.
     *
     * @return string[] Absolute paths, sorted alphabetically by relative path
     * @throws InvalidExtendsException
     */
    public function scan(string $directory, string $pattern, string $excludeAbsolutePath): array
    {
        $pregPattern = $this->toPregPattern($pattern);

        $matches = [];
        $this->collectMatches($directory, '', $pregPattern, $excludeAbsolutePath, $matches);
        sort($matches, SORT_STRING);

        return $matches;
    }

    /**
     * @param string[] $matches
     * @throws InvalidExtendsException
     */
    private function collectMatches(
        string $directory,
        string $relativePath,
        string $pregPattern,
        string $excludeAbsolutePath,
        array &$matches
    ): void {
        $entries = scandir($directory);
        if ($entries === false) {
            throw new InvalidExtendsException(sprintf('Failed to scan the directory "%s".', $directory));
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $absolutePath = $directory . '/' . $entry;
            $entryRelativePath = $relativePath === '' ? $entry : $relativePath . '/' . $entry;

            if (is_dir($absolutePath)) {
                $this->collectMatches($absolutePath, $entryRelativePath, $pregPattern, $excludeAbsolutePath, $matches);
                continue;
            }

            if (!is_file($absolutePath)) {
                continue;
            }

            $resolvedPath = realpath($absolutePath);
            if ($resolvedPath === false || $resolvedPath === $excludeAbsolutePath) {
                continue;
            }

            $matchResult = preg_match($pregPattern, $entryRelativePath);
            if ($matchResult === false) {
                throw new InvalidExtendsException(
                    sprintf('The "extends" pattern "%s" is not a valid regular expression.', $pregPattern)
                );
            }

            if ($matchResult === 1) {
                $matches[] = $resolvedPath;
            }
        }
    }

    /**
     * Wrap a pattern in delimiters for PHP PCRE functions.
     *
     * Patterns are defined without delimiters in configuration files.
     *
     * @throws InvalidExtendsException
     */
    private function toPregPattern(string $pattern): string
    {
        $pregPattern = '#' . str_replace('#', '\#', $pattern) . '#';
        if (@preg_match($pregPattern, '') === false) {
            throw new InvalidExtendsException(
                sprintf('The "extends" pattern "%s" is not a valid regular expression.', $pattern)
            );
        }

        return $pregPattern;
    }
}
