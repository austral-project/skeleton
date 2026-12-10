# Changelog

All notable changes to this bundle are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). All Austral bundles share the same major and minor version.

## [Unreleased]

### Added

- Symfony 7.4 project with the Austral back office (admin, security, design, log, email, cache and domain bundles),
  configured by the Austral recipes (Symfony Flex) at `composer create-project`.
- Firewall of the back office in `config/packages/security.yaml` (login form, login throttling, remember me, logout).
- Docker setup: `Dockerfile` with the targets `php` and `nginx` on the Austral images, `compose.yaml` with MariaDB,
  `.env.docker`, and `script-auto/run.sh` (migrations at the start of the `php` container).
- Smoke test of a created project (`tests/SkeletonTest.php`).
- CI of the skeleton: a project created from the commit (`composer create-project`), its smoke test, the back office
  assets and the Docker images, also every night.
- README: install with PHP, install with Docker only, Docker images and deployment.

### Changed

### Fixed

### Removed

## [4.0.0] - YYYY-MM-DD

### Changed

- Symfony 7.4 support, PHP 8.4 minimum.
- Annotations replaced by PHP attributes.

[Unreleased]: https://github.com/austral-project/skeleton/compare/v4.0.0...4.x
[4.0.0]: https://github.com/austral-project/skeleton/releases/tag/v4.0.0
