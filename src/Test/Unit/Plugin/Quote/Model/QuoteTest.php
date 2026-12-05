<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionDefault\Test\Unit\Plugin\Quote\Model;

use Infrangible\CatalogProductOptionDefault\Plugin\Quote\Model\Quote;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Option;
use Magento\Catalog\Model\Product\Option\Value;
use Magento\Framework\DataObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests adding the default values of select options to the request of a product that is added to the quote.
 */
class QuoteTest extends TestCase
{
    /**
     * Returns an option with the given ID, type and group, with the values 34, 35 and 36, of which the given ones are
     * default values.
     *
     * @param int $optionId
     * @param string $type
     * @param string $group
     * @param int[] $defaultValueIds
     * @param bool $isRequire
     *
     * @return Option
     */
    private function createOption(
        int $optionId,
        string $type,
        string $group,
        array $defaultValueIds,
        bool $isRequire = false
    ): Option {
        $values = [];

        foreach ([34, 35, 36] as $valueId) {
            $isDefault = in_array($valueId, $defaultValueIds, true);

            $value = $this->createStub(Value::class);
            $value->method('getOptionTypeId')->willReturn($valueId);
            $value->method('getData')->willReturnCallback(
                fn(string $key = ''): ?string => $key === 'default' && $isDefault ? '1' : null
            );
            $values[] = $value;
        }

        $option = $this->createStub(Option::class);
        $option->method('getId')->willReturn((string)$optionId);
        $option->method('getType')->willReturn($type);
        $option->method('getGroupByType')->willReturn($group);
        $option->method('getIsRequire')->willReturn($isRequire);
        $option->method('getValues')->willReturn($group === 'select' ? $values : null);

        return $option;
    }

    /**
     * Returns a product with the given options.
     *
     * @param Option[]|null $options
     *
     * @return Product
     */
    private function createProduct(?array $options): Product
    {
        $product = $this->createStub(Product::class);
        $product->method('getOptions')->willReturn($options);

        return $product;
    }

    /**
     * Calls the plugin with the given product and request.
     *
     * @param Product $product
     * @param mixed $request
     *
     * @return array<int, mixed>|null
     */
    private function addProduct(Product $product, mixed $request): ?array
    {
        return (new Quote())->beforeAddProduct(
            $this->createStub(\Magento\Quote\Model\Quote::class),
            $product,
            $request
        );
    }

    public function testAddsTheDefaultValueOfADropDownWithoutValue(): void
    {
        $product = $this->createProduct([$this->createOption(12, 'drop_down', 'select', [35])]);
        $request = new DataObject(['qty' => 2, 'options' => [12 => '']]);

        // the further arguments of Quote::addProduct(), like the process mode, are passed on
        $result = (new Quote())->beforeAddProduct(
            $this->createStub(\Magento\Quote\Model\Quote::class),
            $product,
            $request,
            'full'
        );

        $this->assertSame([$product, $request, 'full'], $result);
        $this->assertSame(['qty' => 2, 'options' => [12 => '35']], $request->getData());
    }

    public function testKeepsTheChosenValue(): void
    {
        $product = $this->createProduct([$this->createOption(12, 'radio', 'select', [35])]);
        $request = new DataObject(['options' => [12 => '36']]);

        $this->assertNull($this->addProduct($product, $request));
        $this->assertSame(['options' => [12 => '36']], $request->getData());
    }

    public function testAddsTheFirstDefaultValueOfRadioButtons(): void
    {
        $product = $this->createProduct([$this->createOption(12, 'radio', 'select', [35, 36])]);
        $request = new DataObject();

        $this->addProduct($product, $request);

        $this->assertSame(['options' => [12 => '35']], $request->getData());
    }

    public function testAddsTheDefaultValuesOfRequiredCheckboxes(): void
    {
        $product = $this->createProduct(
            [
                $this->createOption(12, 'checkbox', 'select', [34, 36], true),
                $this->createOption(13, 'multiple', 'select', [35], true)
            ]
        );
        $request = new DataObject(['options' => [13 => []]]);

        $this->addProduct($product, $request);

        $this->assertSame(['options' => [13 => ['35'], 12 => ['34', '36']]], $request->getData());
    }

    public function testLeavesOptionalCheckboxesWithoutValue(): void
    {
        $product = $this->createProduct([$this->createOption(12, 'checkbox', 'select', [34])]);

        $this->assertNull($this->addProduct($product, new DataObject()));
    }

    public function testCreatesTheRequestFromAQuantity(): void
    {
        $product = $this->createProduct([$this->createOption(12, 'drop_down', 'select', [34])]);

        $result = $this->addProduct($product, 3);

        $this->assertIsArray($result);
        $this->assertInstanceOf(DataObject::class, $result[1]);
        $this->assertSame(['qty' => 3, 'options' => [12 => '34']], $result[1]->getData());
    }

    public function testCreatesTheRequestForOnePiece(): void
    {
        $product = $this->createProduct([$this->createOption(12, 'drop_down', 'select', [34])]);

        $result = $this->addProduct($product, null);

        $this->assertIsArray($result);
        $this->assertInstanceOf(DataObject::class, $result[1]);
        $this->assertSame(['qty' => 1, 'options' => [12 => '34']], $result[1]->getData());
    }

    public function testIgnoresProductsWithoutDefaultValues(): void
    {
        $this->assertNull($this->addProduct($this->createProduct(null), 1));
        $this->assertNull(
            $this->addProduct(
                $this->createProduct(
                    [
                        $this->createOption(12, 'field', 'text', []),
                        $this->createOption(13, 'drop_down', 'select', [])
                    ]
                ),
                1
            )
        );
    }
}
