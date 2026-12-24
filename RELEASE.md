# Release checklist

Before creating a release tag:

- Run `composer validate --strict --no-check-lock`, `composer check`, `composer audit` and `composer dump-autoload --optimize --strict-psr --strict-ambiguous`.
- Confirm all CI jobs pass, including the actual runtime-only Composer consumer install and PHP 8.2–8.5 matrix. PHPStan level 8 is advisory until it is clean.
- Review checksum references, carrier metadata, translations, and legacy regression fixtures. Confirm package name availability at Packagist.
- Update the version in src/Delivery.php, both READMEs and CHANGELOG.md; leave Composer version unset.
- Commit once and push. Tag only after required checks pass:
  `git tag -a v4.1.0 -m "Release Delivery 4.1.0"` and `git push origin v4.1.0`.
- Release workflow runs CI on the tag and creates a GitHub Release only when required jobs pass. Do not replace an already published stable tag.
- First publication: sign in at https://packagist.org/packages/submit and submit https://github.com/sharitonoff/Delivery. Connect the GitHub integration to receive subsequent tag updates. Packagist derives versions from Git tags.
- Confirm the package's official stable version on Packagist, then test in a clean directory:
  `composer require webjob/delivery:4.1.0 --no-interaction`.
- Enable GitHub private vulnerability reporting and branch protection for required CI jobs.

No Packagist token is stored in this repository. First publication and integration setup require the maintainer's account.
