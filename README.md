# Medienreaktor.NeosPatches

[![Packagist Version](https://img.shields.io/packagist/v/medienreaktor/neos-patches)](https://packagist.org/packages/medienreaktor/neos-patches)
[![PHP Version Support](https://img.shields.io/packagist/dependency-v/medienreaktor/neos-patches/php)](https://www.php.net/)
[![CI](https://github.com/medienreaktor/Medienreaktor.NeosPatches/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/medienreaktor/Medienreaktor.NeosPatches/actions/workflows/ci.yml)
[![License](https://img.shields.io/badge/license-GPL--3.0--or--later-blue.svg)](LICENSE)

Fixes for Neos and packages around it, applied as Composer patches until upstream
releases them. Every patch here is also an open upstream pull request; once that is
merged and released, the patch leaves this package.

Requiring this package is all a distribution needs to get every fix:
[cweagans/composer-patches](https://github.com/cweagans/composer-patches) 2 applies the
patches a dependency declares. A patch for a package the distribution does not install is
skipped.

## Patches

| Package | Fix | Upstream |
|---|---|---|
| `neos/neos` | Publishing or discarding a scope without changes of its own is a no-op, so "Publish all" in one site of a multi-site content repository no longer fails while another site has changes | [neos/neos-development-collection#5975](https://github.com/neos/neos-development-collection/pull/5975) |
| `neos/neos` | Tagging a document that already carries the tag itself does not raise its disabled or removed level again, so enabling it leaves no URL answering 404, and a replay of the DocumentUriPathProjection matches the content graph | [neos/neos-development-collection#6080](https://github.com/neos/neos-development-collection/pull/6080) |
| `neos/neos` | Only those may impersonate a user who may also edit that user, the rule the Users module applies: administrators anybody, everybody else only users whose roles are all among their own. A role granted `Neos.Neos:Impersonate` can therefore no longer impersonate an administrator | [neos/neos-development-collection#6092](https://github.com/neos/neos-development-collection/pull/6092) |
| `neos/neos-ui` | The pending changes indicator counts only the changes of the current site | [neos/neos-ui#4178](https://github.com/neos/neos-ui/pull/4178) |
| `neos/neos-ui` | The dimension switcher allows only the dimension values the site's routing maps and the content repository's dimension constraints permit, and marks the others as not allowed, so an editor sees that a site has no URL for them | [neos/neos-ui#4225](https://github.com/neos/neos-ui/pull/4225) |
| `neos/redirecthandler-neosadapter` | No redirects are created while the DocumentUriPathProjection is replayed, so a replay does not recreate redirects for the whole history of a site | [neos/redirecthandler-neosadapter#86](https://github.com/neos/redirecthandler-neosadapter/pull/86) |
| `neos/utility-mediatypes` | `.avif` maps to `image/avif`, so Neos stores AVIF uploads as images instead of documents | [neos/flow-development-collection#3691](https://github.com/neos/flow-development-collection/pull/3691) |
| `neos/contentgraph-doctrinedbaladapter` | Hierarchy relation positions stay integer and unique: inserting between siblings, after an odd position or as a new specialization variant no longer fails with a TypeError, which broke the contentGraph projection; renumbering siblings in a workspace no longer changes their order in other workspaces (9.2 only, proposed as the merge-up of the pull request) | [neos/neos-development-collection#6091](https://github.com/neos/neos-development-collection/pull/6091) |
| `neos/flow` | An object restored without its constructor, such as an entity hydrated by Doctrine or a session object stored before its class had the related entities container, gets the container when it is serialized, so storing it no longer fails on an uninitialized property. Needed with the `neos/media-browser` patch, which gives `BrowserState` that container | [neos/flow-development-collection#3676](https://github.com/neos/flow-development-collection/pull/3676) |
| `neos/media` | Changing the adjustments of an existing image variant, such as its crop, persists the variant, so its old resource is no longer deleted while the variant still points to it | [neos/neos-development-collection#6093](https://github.com/neos/neos-development-collection/pull/6093) |
| `neos/media-browser` | The media browser stores the active tag and asset collection in the session by identifier, so filtering by tag or collection no longer fails | [neos/neos-development-collection#6094](https://github.com/neos/neos-development-collection/pull/6094) |

`composer.json` declares a `conflict` for every patched package below the oldest version
its patches apply to. There is no upper bound: a new upstream release installs as soon as
it is out. If it changes the patched code, `composer update` fails with "No available
patcher was able to apply patch", on the machine that runs it and not in a deployment,
which installs the versions `composer.lock` names and was patched when it was written.
That is the signal to retire the patch or to adapt it. The tests of this package run
against the newest versions every day, so it usually comes from here first.

## Installation

```bash
composer require medienreaktor/neos-patches
```

In a Neos distribution, the site package requires it, like every other runtime package.

The distribution's root `composer.json` allows the plugin and refreshes the patches on
every update:

```json
{
    "config": {
        "allow-plugins": {
            "cweagans/composer-patches": true
        }
    },
    "scripts": {
        "pre-update-cmd": "@php -r \"@unlink('patches.lock.json');\"",
        "post-update-cmd": [
            "@composer patches-relock",
            "@composer patches-repatch"
        ]
    }
}
```

Commit `patches.lock.json`. `composer install` (in CI, in an image build) applies exactly
what it lists.

Why the scripts: composer-patches 2 treats `patches.lock.json` as authoritative and reads
the patches of dependencies only when it creates that file. Without them, an update of
this package keeps applying the patches of the previous release, and an update of a
patched package can fail midway because the old patch no longer applies to it. Deleting
the file before the update lets composer-patches recreate it from the new
`composer.lock`; relocking and repatching afterwards also patches packages the update did
not touch.

To leave out every patch of this package, list it in
`extra.composer-patches.ignore-dependency-patches` of the root `composer.json`.

## Maintaining the patches

### Adding a patch

1. Open the upstream pull request first. A patch without one is not accepted here.
2. Put the patch under `patches/<vendor>/<package>/<what-it-fixes>.patch`, as a diff
   relative to the patched package's root (`--strip=1`, the way `git diff` writes it).
3. Declare it in `composer.json` under `extra.patches`:

   ```json
   {
       "description": "What the fix changes for a user of the package",
       "url": "https://raw.githubusercontent.com/medienreaktor/Medienreaktor.NeosPatches/<next release>/patches/<vendor>/<package>/<file>.patch",
       "sha256": "<sha256sum of the file>",
       "extra": {
           "upstream": "https://github.com/<owner>/<repo>/pull/<number>"
       }
   }
   ```

4. Add the patched package to `require-dev`, and a `conflict` entry below the oldest
   version the patch applies to.
5. Run `composer test`. It checks every declaration against its file and applies the
   patches of each package to the installed version, in the order `composer.json`
   declares them and with `git apply` like composer-patches, so a patch has to apply on
   top of the patches before it without fuzz. CI does so with the lowest and the highest
   versions the constraints allow, on every push and every day.

### Retiring a patch

When upstream releases the fix, the patch no longer applies to the new version. Remove
the file and its declaration, and move the package's `conflict` entry up to the release
that contains the fix, so a distribution cannot keep an older version without it.

### Releasing

The URLs name the tag of the release that ships the patches, so a release commit
(`chore(release): X.Y.Z`) moves them along with the changelog:

1. Move what `## [Unreleased]` in `CHANGELOG.md` holds under `## [X.Y.Z] - <date>`, with
   its link reference.
2. Point every URL in `composer.json` at the new tag:
   `sed -i 's#/Medienreaktor.NeosPatches/[^/]*/patches/#/Medienreaktor.NeosPatches/X.Y.Z/patches/#' composer.json`
3. `composer test` fails if a URL names another release than the newest in the changelog,
   or a checksum does not match.
4. Commit, tag `X.Y.Z`, push both. Distributions then run
   `composer update medienreaktor/neos-patches`.

## License

[GPL-3.0-or-later](LICENSE), like Neos. The patches change code of their upstream
projects, under those projects' licenses.
