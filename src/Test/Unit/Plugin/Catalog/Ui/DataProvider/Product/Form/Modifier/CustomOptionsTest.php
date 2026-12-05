<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionDefault\Test\Unit\Plugin\Catalog\Ui\DataProvider\Product\Form\Modifier;

use FeWeDev\Base\Arrays;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductOptionDefault\Plugin\Catalog\Ui\DataProvider\Product\Form\Modifier\CustomOptions;
use PHPUnit\Framework\TestCase;

/**
 * Tests adding the checkbox "Default" to the values of select options in the product form.
 */
class CustomOptionsTest extends TestCase
{
    /** @var string[] */
    private const FIELDS_PATH = [
        'custom_options', 'children', 'options', 'children', 'record', 'children', 'container_option', 'children',
        'values', 'children', 'record', 'children'
    ];

    /**
     * Returns the array at the given path of the meta data.
     *
     * @param array<int|string, mixed> $meta
     * @param string[] $path
     *
     * @return array<int|string, mixed>
     */
    private function getArray(array $meta, array $path): array
    {
        foreach ($path as $key) {
            $this->assertIsArray($meta[$key] ?? null, $key);

            $meta = $meta[$key];
        }

        return $meta;
    }

    public function testAddsTheDefaultCheckboxToTheValues(): void
    {
        $title = ['arguments' => ['data' => ['config' => ['label' => 'Title']]]];
        $meta = [];

        $reference = &$meta;

        foreach (self::FIELDS_PATH as $key) {
            $reference[$key] = [];
            $reference = &$reference[$key];
        }

        $reference['title'] = $title;

        unset($reference);

        $result = (new CustomOptions(new Arrays(new Variables())))->afterModifyMeta(
            $this->createStub(\Magento\Catalog\Ui\DataProvider\Product\Form\Modifier\CustomOptions::class),
            $meta
        );

        $fields = $this->getArray($result, self::FIELDS_PATH);

        $this->assertSame($title, $fields['title']);

        $config = $this->getArray($fields, ['default', 'arguments', 'data', 'config']);

        $this->assertSame('Default', $config['label'] instanceof \Stringable ? (string)$config['label'] : null);
        $this->assertSame('checkbox', $config['formElement']);
        $this->assertSame('default', $config['dataScope']);
        $this->assertSame(['true' => '1', 'false' => '0'], $config['valueMap']);
    }
}
