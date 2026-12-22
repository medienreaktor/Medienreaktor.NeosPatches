# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.3.0] - 2026-12-22

### Added

- `neos/media-browser`: the media browser stores the active tag and asset collection in
  the session by identifier, so filtering by tag or collection no longer fails with
  "has an entity reference Flow could not detect"
  ([neos/neos-development-collection#6094](https://github.com/neos/neos-development-collection/pull/6094)).
- `neos/flow`: an object restored without its constructor, such as an entity hydrated by
  Doctrine or a session object stored before its class had the related entities
  container, gets the container when it is serialized
  ([neos/flow-development-collection#3676](https://github.com/neos/flow-development-collection/pull/3676)).
  Without it, every session that used the media browser before the `neos/media-browser`
  patch failed to be stored on each request until its user logged in again.
- `neos/media`: changing the adjustments of an existing image variant, such as its crop,
  persists the variant, so its old resource is no longer deleted while the variant still
  points to it, which failed with a foreign key violation
  ([neos/neos-development-collection#6093](https://github.com/neos/neos-development-collection/pull/6093)).

### Changed

- The patched packages have no upper bound any more: a new upstream release installs as
  soon as it is out, instead of waiting for a release of this package. A patch it breaks
  makes `composer update` fail, where it is noticed; the tests of this package run
  against the newest versions every day to notice it first.

### Removed

- `jonnitto/prettyembedhelper`: the ImageService patch, released upstream in 8.5.1. The
  package conflicts with versions before 8.5.1 now.

## [1.2.2] - 2026-12-21

### Fixed

- `neos/redirecthandler-neosadapter`: conflicts with versions before 5.0.4, which the
  patch does not apply to without fuzz, so composer-patches failed on them.

## [1.2.1] - 2026-12-21

### Fixed

- `neos/neos-ui`: the dimension switcher patch of 1.2.0 applies after the pending changes
  patch. In 1.2.0 it did not, so `composer update` failed with "No available patcher was
  able to apply patch". The package's tests now apply all patches of a package in order
  with `git apply`, as composer-patches does.

## [1.2.0] - 2026-12-21

### Added

- `neos/neos-ui`: the dimension switcher allows only the dimension values the site's
  routing maps (for `UriPathResolverFactory`, the keys of `dimensionValueMapping`) and the
  content repository's dimension constraints permit. Other values are marked as not
  allowed, so an editor sees that a site has no URL for them
  ([neos/neos-ui#4225](https://github.com/neos/neos-ui/pull/4225)).

## [1.1.0] - 2026-12-21

### Added

- `neos/neos`: only those may impersonate a user who may also edit that user, the rule
  the Users module applies, so a role granted `Neos.Neos:Impersonate` can no longer
  impersonate an administrator
  ([neos/neos-development-collection#6092](https://github.com/neos/neos-development-collection/pull/6092)).
  A distribution that guarded impersonation itself can drop that guard.

## [1.0.0] - 2026-12-21

The first release collects the patches that medienreaktor's Neos 9.2 distributions
carried one by one. A distribution that declared any of them in its own `extra.patches`
drops them there, then runs `composer patches-relock` and `composer patches-repatch`.

### Added

- `neos/neos`: publishing or discarding a scope without changes of its own is a no-op, so
  "Publish all" in one site of a multi-site content repository no longer fails while
  another site has changes
  ([neos/neos-development-collection#5975](https://github.com/neos/neos-development-collection/pull/5975)).
- `neos/neos`: tagging a document that already carries the tag itself does not raise its
  disabled or removed level again, so enabling it leaves no URL answering 404
  ([neos/neos-development-collection#6080](https://github.com/neos/neos-development-collection/pull/6080)).
- `neos/neos-ui`: the pending changes indicator counts only the changes of the current
  site ([neos/neos-ui#4178](https://github.com/neos/neos-ui/pull/4178)).
- `neos/redirecthandler-neosadapter`: no redirects while the DocumentUriPathProjection is
  replayed ([neos/redirecthandler-neosadapter#86](https://github.com/neos/redirecthandler-neosadapter/pull/86)).
- `neos/utility-mediatypes`: `.avif` maps to `image/avif`, so AVIF uploads are stored as
  images ([neos/flow-development-collection#3691](https://github.com/neos/flow-development-collection/pull/3691)).
- `neos/contentgraph-doctrinedbaladapter`: hierarchy relation positions stay integer and
  unique, so inserting a node or creating a specialization variant no longer fails with a
  TypeError that broke the contentGraph projection, and renumbering siblings in a
  workspace no longer changes their order in other workspaces
  ([neos/neos-development-collection#6091](https://github.com/neos/neos-development-collection/pull/6091)).
  A replay of the content graph projection repairs positions written before.
- `jonnitto/prettyembedhelper`: ImageService recognises node types with the Metadata
  mixin ([jonnitto/Jonnitto.PrettyEmbedHelper#42](https://github.com/jonnitto/Jonnitto.PrettyEmbedHelper/pull/42)).

[Unreleased]: https://github.com/medienreaktor/Medienreaktor.NeosPatches/compare/1.3.0...HEAD
[1.3.0]: https://github.com/medienreaktor/Medienreaktor.NeosPatches/compare/1.2.2...1.3.0
[1.2.2]: https://github.com/medienreaktor/Medienreaktor.NeosPatches/compare/1.2.1...1.2.2
[1.2.1]: https://github.com/medienreaktor/Medienreaktor.NeosPatches/compare/1.2.0...1.2.1
[1.2.0]: https://github.com/medienreaktor/Medienreaktor.NeosPatches/compare/1.1.0...1.2.0
[1.1.0]: https://github.com/medienreaktor/Medienreaktor.NeosPatches/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/medienreaktor/Medienreaktor.NeosPatches/releases/tag/1.0.0
