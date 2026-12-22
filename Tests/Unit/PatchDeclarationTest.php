<?php

declare(strict_types=1);

namespace Medienreaktor\NeosPatches\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * What a consumer downloads must be what this repository holds, and every patch must
 * name the upstream pull request that will retire it.
 */
final class PatchDeclarationTest extends TestCase
{
    private const URL_PATTERN = '#^https://raw\.githubusercontent\.com/medienreaktor/Medienreaktor\.NeosPatches/(?<ref>[^/]+)/(?<path>patches/(?<package>[a-z0-9-]+/[a-z0-9-]+)/[a-z0-9-]+\.patch)$#';

    /**
     * @return array<string, array{string, array{description: string, url: string, sha256: string, extra: array{upstream: string}}}>
     */
    public static function patches(): array
    {
        return PatchManifest::patches();
    }

    /**
     * @param array{description: string, url: string, sha256: string, extra: array{upstream: string}} $patch
     */
    #[Test]
    #[DataProvider('patches')]
    public function pointsAtItsFileInThisRepository(string $package, array $patch): void
    {
        if (preg_match(self::URL_PATTERN, $patch['url'], $matches) !== 1) {
            self::fail($patch['url'] . ' does not match ' . self::URL_PATTERN);
        }
        self::assertSame($package, $matches['package'], 'A patch lives under patches/<vendor>/<package>/ of the package it patches.');
        self::assertFileExists(PatchManifest::PACKAGE_ROOT . '/' . $matches['path']);
    }

    /**
     * @param array{description: string, url: string, sha256: string, extra: array{upstream: string}} $patch
     */
    #[Test]
    #[DataProvider('patches')]
    public function declaresTheChecksumOfItsFile(string $package, array $patch): void
    {
        $file = PatchManifest::PACKAGE_ROOT . '/' . PatchManifest::localPath($patch['url']);

        self::assertSame(hash_file('sha256', $file), $patch['sha256'], 'Run the release steps in README.md after changing a patch.');
    }

    /**
     * @param array{description: string, url: string, sha256: string, extra: array{upstream: string}} $patch
     */
    #[Test]
    #[DataProvider('patches')]
    public function namesItsUpstreamPullRequest(string $package, array $patch): void
    {
        self::assertMatchesRegularExpression('#^https://github\.com/[\w.-]+/[\w.-]+/pull/\d+$#', $patch['extra']['upstream']);
        self::assertNotSame('', trim($patch['description']));
    }

    /**
     * @param array{description: string, url: string, sha256: string, extra: array{upstream: string}} $patch
     */
    #[Test]
    #[DataProvider('patches')]
    public function boundsAndTestsThePackageItPatches(string $package, array $patch): void
    {
        $composer = PatchManifest::composer();

        self::assertArrayHasKey($package, $composer['conflict'] ?? [], 'A conflict entry excludes the versions below the oldest the patch applies to.');
        self::assertArrayHasKey($package, $composer['require-dev'] ?? [], 'require-dev installs the package, so PatchApplicationTest can apply the patch to it.');
    }

    /**
     * A patch is downloaded from the tag of the release that ships it, so all URLs name the
     * same tag, and it is the newest release in CHANGELOG.md.
     */
    #[Test]
    public function downloadsFromTheNewestReleaseInTheChangelog(): void
    {
        $refs = [];
        foreach (PatchManifest::patches() as [, $patch]) {
            if (preg_match(self::URL_PATTERN, $patch['url'], $matches) === 1) {
                $refs[] = $matches['ref'];
            }
        }
        preg_match('/^## \[(\d+\.\d+\.\d+)\]/m', (string)file_get_contents(PatchManifest::PACKAGE_ROOT . '/CHANGELOG.md'), $release);

        self::assertNotEmpty($refs);
        self::assertSame([$release[1] ?? 'no release in CHANGELOG.md'], array_values(array_unique($refs)));
    }

    #[Test]
    public function declaresEveryPatchFileOnce(): void
    {
        $declared = array_map(
            static fn (array $entry): string => PatchManifest::localPath($entry[1]['url']),
            array_values(PatchManifest::patches())
        );
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(PatchManifest::PACKAGE_ROOT . '/patches', \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            assert($file instanceof \SplFileInfo);
            $files[] = 'patches/' . substr($file->getPathname(), strlen(PatchManifest::PACKAGE_ROOT . '/patches/'));
        }
        sort($declared);
        sort($files);

        self::assertSame($files, $declared);
    }
}
