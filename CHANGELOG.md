# Changelog

## Unreleased

### Changed

- The prepended Doctrine mapping of the bundle's entities has no `alias` any more: DoctrineBundle 3.4 deprecates
  it, and the short alias syntax (`AlengoContentExtra:…`) is gone since Doctrine ORM 3. The Gedmo tree mapping of the
  test application has none either.

## 1.7.2

### Changed

- Article and Snippet Additional Data tab without the "live" permission: the filtered save dropdown
  keeps the keys Sulu 3.1 gives its entries since d5df2d0 (`save_draft`, `request_for_publish`, …),
  like the core tabs. A list of entries stays a list, so Sulu 3.0.x and older 3.1 builds still get an
  array, not an object. Tests cover the new "bypass review and publish" entry, which was already dropped.

## 1.7.0 (unreleased)

### Added

- Sulu 3.1 review workflow: the Additional Data tab carries the core review toolbar (request for publish,
  approval overlay, locked while a request is open); Sulu 3.0.x keeps the previous save/publish toolbar.
- Pre-validator `additional_data_required` for Sulu 3.1 request workflows.
- `sourceLinkResolved` navigation marker, `false` when the target of a link page is gone.
- Admin translations (de, en, it) for the default tab title and the pre-validator.
- Visible conditions understand the jexl `|length` transform and dotted paths into nested data.
- The container build fails on a key listed both as localized and unlocalized, and on an
  `entity_class` that does not implement `AdditionalDataInterface`.
- Tests, PHPStan (level max), PHP-CS-Fixer, Rector and GitHub Actions CI.
- Functional tests booting a minimal Sulu application (admin and website) on every CI combination,
  covering Symfony 6.4, 7.4 and 8.

### Fixed

- The Snippet Additional Data tab is registered again on Sulu 3.1, which groups snippets per type.
- PHP 8.2: `NavigationLinkTypeResolver` used a typed class constant (PHP 8.3+), a fatal error on 8.2.
- Version restore detaches only the restored content root, so pending changes of other content loaded
  in the same request are no longer lost.
- Smart content: a resource referenced by two smart contents with different `properties` gets the fields
  of each, no longer a mix of both.
- `resolve_target_entities` for pages is only registered when `sulu_page` is installed.
- The bundle entities are mapped by the bundle itself; they were silently unmapped in applications
  without `doctrine.orm.auto_mapping: true`.

### Changed

- Requires Sulu ^3.0.8, which fixes several security advisories of earlier 3.0 releases.
- Declares the directly used packages (Doctrine ORM/DBAL, Symfony Config, DependencyInjection,
  HttpKernel, Translation, Service Contracts) instead of relying on Sulu to pull them in.

## 1.6.7 and earlier

See the [release tags](https://github.com/alengodev/SuluContentExtraBundle/tags).
