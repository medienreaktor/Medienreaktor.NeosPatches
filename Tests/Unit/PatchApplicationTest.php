<?php

declare(strict_types=1);

namespace Medienreaktor\NeosPatches\Tests\Unit;

use Composer\InstalledVersions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The patches of a package apply, in the order composer.json declares them, to the version
 * of that package Composer installed for this run. CI installs the lowest and the highest
 * versions the constraints allow, so the conflict entries in composer.json are proven at
 * both ends.
 *
 * The patches are applied the way cweagans/composer-patches applies them by default: with
 * `git apply -p1` in a temporary git repository, which allows no fuzz, one after the other,
 * so a patch that changes the context of a later one fails here. Not through the plugin:
 * composer.json disables it here, because the URLs name a release tag that does not exist
 * before the release. The installed package stays untouched; the patches go to a copy.
 */
final class PatchApplicationTest extends TestCase
{
    private ?string $workingCopy = null;

    /**
     * @return array<string, array{string, list<array{description: string, url: string, sha256: string, extra: array{upstream: string}}>}>
     */
    public static function packages(): array
    {
        $packages = [];
        foreach (PatchManifest::patches() as [$package, $patch]) {
            $packages[$package] ??= [$package, []];
            $packages[$package][1][] = $patch;
        }

        return $packages;
    }

    /**
     * @param list<array{description: string, url: string, sha256: string, extra: array{upstream: string}}> $patches
     */
    #[Test]
    #[DataProvider('packages')]
    public function appliesInOrderToTheInstalledVersion(string $package, array $patches): void
    {
        $installPath = InstalledVersions::getInstallPath($package);
        self::assertNotNull($installPath, $package . ' is not installed; add it to require-dev.');

        $this->workingCopy = sys_get_temp_dir() . '/neos-patches-' . bin2hex(random_bytes(6));
        $this->shell('cp -R %s %s', $installPath, $this->workingCopy);
        $this->shell('git -C %s init -q', $this->workingCopy);

        foreach ($patches as $patch) {
            [$exitCode, $output] = $this->shell(
                'git -C %s apply -p1 %s',
                $this->workingCopy,
                PatchManifest::PACKAGE_ROOT . '/' . PatchManifest::localPath($patch['url'])
            );
            self::assertSame(
                0,
                $exitCode,
                sprintf(
                    "%s does not apply to %s %s after the patches declared before it:\n%s",
                    basename($patch['url']),
                    $package,
                    InstalledVersions::getPrettyVersion($package),
                    $output
                )
            );
        }
    }

    protected function tearDown(): void
    {
        if ($this->workingCopy !== null) {
            $this->shell('rm -rf %s', $this->workingCopy);
        }
    }

    /**
     * @return array{int, string} exit code and combined output
     */
    private function shell(string $format, string ...$arguments): array
    {
        exec(sprintf($format, ...array_map('escapeshellarg', $arguments)) . ' 2>&1', $output, $exitCode);

        return [$exitCode, implode("\n", $output)];
    }
}
