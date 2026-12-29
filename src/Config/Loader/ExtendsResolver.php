<?php

declare(strict_types=1);

namespace Smile\GdprDump\Config\Loader;

final class ExtendsResolver
{
    public function __construct(
        private FileLocatorInterface $fileLocator,
        private ExtendsPatternScanner $patternScanner
    ) {
    }

    /**
     * Resolve "extends" entries to a list of absolute configuration file paths.
     *
     * @return string[]
     * @throws FileNotFoundException
     * @throws InvalidExtendsException
     */
    public function resolve(mixed $extends, string $currentConfigFile): array
    {
        $currentDirectory = dirname($currentConfigFile);
        $excludeAbsolutePath = realpath($currentConfigFile) ?: $currentConfigFile;
        $resolvedPaths = [];

        foreach ($this->normalizeExtends($extends) as $entry) {
            foreach ($this->resolveEntry($entry, $currentDirectory, $excludeAbsolutePath) as $path) {
                $resolvedPaths[] = $path;
            }
        }

        return $resolvedPaths;
    }

    /**
     * @return list<mixed>
     * @throws InvalidExtendsException
     */
    private function normalizeExtends(mixed $extends): array
    {
        if (is_string($extends)) {
            return [$extends];
        }

        if (!is_array($extends)) {
            throw new InvalidExtendsException('The "extends" configuration must be a string or a list of entries.');
        }

        if (array_key_exists('path', $extends) || array_key_exists('pattern', $extends)) {
            if (!isset($extends['path'], $extends['pattern'])) {
                throw new InvalidExtendsException(
                    'A pattern "extends" entry must define both "path" and "pattern" properties.'
                );
            }

            return [$extends];
        }

        return array_values($extends);
    }

    /**
     * @return string[]
     * @throws FileNotFoundException
     * @throws InvalidExtendsException
     */
    private function resolveEntry(mixed $entry, string $currentDirectory, string $excludeAbsolutePath): array
    {
        if (is_string($entry)) {
            return [$this->fileLocator->locate($entry, $currentDirectory)];
        }

        if (!is_array($entry)) {
            throw new InvalidExtendsException('Each "extends" entry must be a string or a pattern definition.');
        }

        if (!isset($entry['path'], $entry['pattern'])) {
            throw new InvalidExtendsException(
                'A pattern "extends" entry must define both "path" and "pattern" properties.'
            );
        }

        if (!is_string($entry['path']) || !is_string($entry['pattern'])) {
            throw new InvalidExtendsException('The "path" and "pattern" properties must be strings.');
        }

        $unexpectedKeys = array_diff(array_keys($entry), ['path', 'pattern']);
        if ($unexpectedKeys !== []) {
            throw new InvalidExtendsException(
                sprintf(
                    'Unknown properties in a pattern "extends" entry: %s.',
                    implode(', ', $unexpectedKeys)
                )
            );
        }

        $directory = $this->fileLocator->locateDirectory($entry['path'], $currentDirectory);

        return $this->patternScanner->scan($directory, $entry['pattern'], $excludeAbsolutePath);
    }
}
