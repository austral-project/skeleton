# Changelog

All notable changes to this bundle are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). All Austral bundles share the same major and minor version.

## [Unreleased]

### Added

- Symfony 7.4 project with the Austral back office (admin, security, design, log, email, cache and domain bundles),
  configured by the Austral recipes (Symfony Flex) at `composer create-project`.
- Firewall of the back office in `config/packages/security.yaml` (login form, login throttling, remember me, logout).
- Firewall `austral_graphic_items` (`/graphic-items/libraries/`, context of the back office): the selector of the pictos of
  austral/graphic-items-bundle loads its lists with the session of the back office. Nothing is public.
- Docker setup: `Dockerfile` with the targets `php` and `nginx` on the Austral images, `compose.yaml` with MariaDB,
  `.env.docker`, and `script-auto/run.sh` (migrations at the start of the `php` container).
- Smoke test of a created project (`tests/SkeletonTest.php`).
- CI of the skeleton: a project created from the commit (`composer create-project`), its smoke test, the back office
  assets and the Docker images, also every night.
- README: install with PHP, install with Docker only, Docker images and deployment.

- `phpstan.dist.neon` (level 5): `composer phpstan` and `composer check` had no configuration in the created project.
- `AUSTRAL_HTTP_ENV` (`prod` by default) and `AUSTRAL_TWO_FACTOR_KEY` (empty by default) in `compose.yaml`, given to the
  `php` container, and in `.env.docker`.
- Volume `storage` in `compose.yaml` (private files of austral/entity-file-bundle).
- `passkey` in the firewall of the back office (`config/packages/security.yaml`), commented: login with a passkey.

### Changed

- `trustedTokenVersion` in `remember_me.signature_properties` of the back office: the "remember me" cookies stop when a
  passkey or the two-factor method of the user changes. The cookies given before stop working once.
- The Austral recipes are read on `raw.githubusercontent.com`: the API of GitHub refuses the requests over its limit, and
  the project was then created without its files.
- The created project keeps `.editorconfig` and `.php-cs-fixer.dist.php` (2-space indentation), without the header of
  Austral in its files; `CHANGELOG.md` is no longer copied.
- README: website-bundle, `AUSTRAL_HTTP_ENV`, `austral:admin:roles`, SQLite, quality tools.

### Fixed

- Docker: `/storage/` is not sent to the build, and the folder belongs to `www-data` in the image. The private files entered
  the image and were lost with a new container.
- README: the commands of Docker Compose use an alias, the variable `$E` did not work with zsh.

### Removed

## [4.0.0] - YYYY-MM-DD

### Changed

- Symfony 7.4 support, PHP 8.4 minimum.
- Annotations replaced by PHP attributes.

[Unreleased]: https://github.com/austral-project/skeleton/compare/v4.0.0...4.x
[4.0.0]: https://github.com/austral-project/skeleton/releases/tag/v4.0.0
