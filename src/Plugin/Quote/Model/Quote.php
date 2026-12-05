<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionDefault\Plugin\Quote\Model;

use Magento\Catalog\Api\Data\ProductCustomOptionInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Option;
use Magento\Framework\DataObject;

/**
 * Adds the default values of select options without a value to the request of a product that is added to the quote.
 * Every way of adding products, like the cart of the storefront, GraphQL, REST, orders in the admin and reorders,
 * ends in Quote::addProduct(), where Magento checks the required options.
 */
class Quote
{
    /** @var string[] */
    private const MULTIPLE_TYPES = [
        ProductCustomOptionInterface::OPTION_TYPE_CHECKBOX,
        ProductCustomOptionInterface::OPTION_TYPE_MULTIPLE
    ];

    /**
     * Adds the default values of the select options that the request has no value for.
     *
     * @param \Magento\Quote\Model\Quote $subject
     * @param Product $product
     * @param mixed $request
     * @param mixed $arguments
     *
     * @return array|null
     * @phpstan-return array<int, mixed>|null
     *
     * @noinspection PhpUnusedParameterInspection
     */
    public function beforeAddProduct(
        \Magento\Quote\Model\Quote $subject,
        Product $product,
        mixed $request = null,
        mixed ...$arguments
    ): ?array {
        $defaultValues = $this->getDefaultValues($product);

        if (count($defaultValues) === 0) {
            return null;
        }

        // like Quote::addProduct(): no request means one piece, a number is the quantity
        if ($request === null || is_numeric($request)) {
            $request = new DataObject(['qty' => $request ?? 1]);
        }

        if (! $request instanceof DataObject) {
            return null;
        }

        $optionValues = $request->getData('options');

        if (! is_array($optionValues)) {
            $optionValues = [];
        }

        $changed = false;

        foreach ($defaultValues as $optionId => $defaultValue) {
            $optionValue = $optionValues[$optionId] ?? null;

            if ($optionValue === null || $optionValue === '' || $optionValue === []) {
                $optionValues[$optionId] = $defaultValue;
                $changed = true;
            }
        }

        if (! $changed) {
            return null;
        }

        $request->setData('options', $optionValues);

        return array_merge([$product, $request], array_values($arguments));
    }

    /**
     * Returns the default values of the select options of the product by option ID.
     *
     * Drop-downs, radio buttons and other types with one value get the first default value, required checkboxes and
     * multiple selects the list of default values. Without a requirement, choosing no value is a valid choice for
     * these.
     *
     * @param Product $product
     *
     * @return array
     * @phpstan-return array<int|string, string|string[]>
     */
    public function getDefaultValues(Product $product): array
    {
        $defaultValues = [];

        foreach ($product->getOptions() ?? [] as $option) {
            if (! $option instanceof Option ||
                $option->getGroupByType() !== ProductCustomOptionInterface::OPTION_GROUP_SELECT) {

                continue;
            }

            $isMultiple = in_array($option->getType(), self::MULTIPLE_TYPES, true);

            if ($isMultiple && ! $option->getIsRequire()) {
                continue;
            }

            $valueIds = [];

            foreach ($option->getValues() ?? [] as $value) {
                if ($value instanceof DataObject && $value->getData('default')) {
                    $valueIds[] = (string)$value->getOptionTypeId();
                }
            }

            if (count($valueIds) > 0) {
                $defaultValues[$option->getId()] = $isMultiple ? $valueIds : $valueIds[0];
            }
        }

        return $defaultValues;
    }
}
