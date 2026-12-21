<?php

declare(strict_types=1);

namespace Medienreaktor\NeosPatches\Tests\Unit;

/**
 * The patches composer.json declares, read for the tests.
 */
final class PatchManifest
{
    public const PACKAGE_ROOT = __DIR__ . '/../..';

    /**
     * @return array<string, mixed>
     */
    public static function composer(): array
    {
        $composer = json_decode(
            (string)file_get_contents(self::PACKAGE_ROOT . '/composer.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        assert(is_array($composer));

        return $composer;
    }

    /**
     * Every declared patch, keyed "<package>: <file>" for readable test names.
     *
     * @return array<string, array{string, array{description: string, url: string, sha256: string, extra: array{upstream: string}}}>
     */
    public static function patches(): array
    {
        $patches = [];
        foreach (self::composer()['extra']['patches'] ?? [] as $package => $definitions) {
            foreach ($definitions as $definition) {
                $patches[$package . ': ' . basename((string)$definition['url'])] = [$package, $definition];
            }
        }

        return $patches;
    }

    /**
     * The path of a patch inside this repository, from its URL.
     */
    public static function localPath(string $url): string
    {
        $position = strpos($url, '/patches/');

        return $position === false ? '' : substr($url, $position + 1);
    }
}
