# Changelog

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-foundation` 3.0.
- The default values are added by a plugin of `Magento\Quote\Model\Quote::addProduct()` instead of
  `Magento\Checkout\Model\Cart::addProduct()`; the class `Plugin\Checkout\Model\Cart` is removed.
- The column `default` is declared in `db_schema.xml` instead of an install script; existing values are kept.

### Fixed

- Products added through GraphQL, the REST API, orders created in the admin or reorders did not get the default
  values, so that adding them failed when the option was required.
- Default values of radio buttons, checkboxes and multiple selects were ignored, although the product form offers the
  checkbox "Default" for them. Checkboxes and multiple selects get them if the option is required.
- The module used `fewedev/base`, `infrangible/m2-core`, `magento/module-catalog`, `magento/module-checkout` and
  `magento/module-ui` without requiring them.

### Changed

- The label "Default" is translated into 24 locales.
- The module is loaded after the modules it uses.
- Checks with PHPStan level 9, the Magento coding standard and unit tests on every push.

### Added

- Unit tests.
- README with the behavior, the configuration, the requirements and the installation.
