<?php

declare(strict_types=1);

namespace Medienreaktor\NeosPatches\Tests\Unit;

use Composer\InstalledVersions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Every patch applies to the version of its package that Composer installed for this
 * run. CI installs the lowest and the highest versions the constraints allow, so the
 * conflict entries in composer.json are proven at both ends.
 *
 * The patches are applied with a dry run of patch(1), the way cweagans/composer-patches
 * applies them, not through the plugin: composer.json disables it here, because the URLs
 * name a release tag that does not exist before the release.
 */
final class PatchApplicationTest extends TestCase
{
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
    public function appliesToTheInstalledVersion(string $package, array $patch): void
    {
        $installPath = InstalledVersions::getInstallPath($package);
        self::assertNotNull($installPath, $package . ' is not installed; add it to require-dev.');

        $command = sprintf(
            'patch --dry-run --forward --batch --strip=1 --directory=%s --input=%s 2>&1',
            escapeshellarg($installPath),
            escapeshellarg(PatchManifest::PACKAGE_ROOT . '/' . PatchManifest::localPath($patch['url']))
        );
        exec($command, $output, $exitCode);

        self::assertSame(
            0,
            $exitCode,
            sprintf("%s does not apply to %s %s:\n%s", basename($patch['url']), $package, InstalledVersions::getPrettyVersion($package), implode("\n", $output))
        );
    }
}
