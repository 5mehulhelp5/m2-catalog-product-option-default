# Infrangible Catalog Product Option Default

Lets you mark default values of select options. They are used automatically when a product is added to the cart
without a choice for that option.

## Behavior

- The values of select options (Drop-down, Radio Buttons, Checkbox, Multiple Select and other types of the group
  "Select", like "Select2" of the module
  [Catalog Product Option Select2](https://www.infrangible.dev/modules/catalog-product-option-select2)) get the
  checkbox "Default" in the product form.
- When a product is added to the cart and the request has no value for such an option, the default value is added:
  - drop-downs, radio buttons and the other types with one value get the first default value
  - checkboxes and multiple selects get all default values, but only if the option is required, because choosing
    nothing is a valid choice for optional ones
- A value that was chosen is never replaced.
- This applies to every way of adding products: the cart of the storefront (product page, category pages, widgets),
  GraphQL, the REST API, orders created in the admin, reorders and wish lists. The module hooks into
  `Magento\Quote\Model\Quote::addProduct()`, where Magento checks the required options.
- To show a value as chosen when the product page opens, use the module
  [Catalog Product Option Preselect](https://www.infrangible.dev/modules/catalog-product-option-preselect).

## Configuration

Open a product in the admin, go to Customizable Options and tick "Default" on the values that should be used when
nothing is chosen. There are no settings.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-catalog-product-option-default
bin/magento module:enable Infrangible_CatalogProductOptionDefault
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Catalog Product Option Default is licensed under the MIT License - see the LICENSE file for details.
