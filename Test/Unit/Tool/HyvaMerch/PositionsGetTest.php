<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpHyvaCommerceTools\Test\Unit\Tool\HyvaMerch;

use Magebit\McpHyvaCommerceTools\Api\FeatureCheckerInterface;
use Magebit\McpHyvaCommerceTools\Model\Merchandising\CategoryPositions;
use Magebit\McpHyvaCommerceTools\Model\Security\CatalogScopeReader;
use Magebit\McpHyvaCommerceTools\Model\Security\StoreScopeGuard;
use Magebit\McpHyvaCommerceTools\Tool\HyvaMerch\Category\PositionsGet;
use Magebit\Mcp\Exception\ForbiddenException;
use PHPUnit\Framework\TestCase;

class PositionsGetTest extends TestCase
{
    public function testACategoryOutsideTheCallersStoreScopeIsRefused(): void
    {
        $positions = $this->createMock(CategoryPositions::class);
        $positions->expects(self::never())->method('get');

        $this->expectException(ForbiddenException::class);
        $this->tool($positions, false)->execute(['category_id' => 15]);
    }

    public function testACategoryInsideTheCallersStoreScopeIsRead(): void
    {
        $positions = $this->createMock(CategoryPositions::class);
        $positions->expects(self::once())->method('get')->with(15, 100)
            ->willReturn(['category' => ['id' => 15], 'products' => []]);

        $this->tool($positions, true)->execute(['category_id' => 15]);
    }

    /**
     * @param CategoryPositions $positions
     * @param bool $inScope
     * @return PositionsGet
     */
    private function tool(CategoryPositions $positions, bool $inScope): PositionsGet
    {
        $features = $this->createMock(FeatureCheckerInterface::class);
        $features->method('isAvailable')->willReturn(true);
        $reader = $this->createMock(CatalogScopeReader::class);
        $reader->method('categoryPaths')->with([15])->willReturn([15 => '1/2/15']);
        $guard = $this->createMock(StoreScopeGuard::class);
        $guard->method('allowsCategoryPath')->with('1/2/15')->willReturn($inScope);

        return new PositionsGet($features, $positions, $reader, $guard);
    }
}
