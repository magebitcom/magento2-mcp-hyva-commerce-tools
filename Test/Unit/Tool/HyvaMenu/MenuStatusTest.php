<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpHyvaCommerceTools\Test\Unit\Tool\HyvaMenu;

use Hyva\CmsLiveviewEditor\Model\Component\Provider as ComponentProvider;
use Magebit\McpHyvaCommerceTools\Api\Adapter\MenuGatewayInterface;
use Magebit\McpHyvaCommerceTools\Api\FeatureCheckerInterface;
use Magebit\McpHyvaCommerceTools\Tool\HyvaMenu\Menu\MenuStatus;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class MenuStatusTest extends TestCase
{
    public function testMenuDetailsNeedTheMenuViewPermission(): void
    {
        $gateway = $this->createMock(MenuGatewayInterface::class);
        $gateway->expects(self::never())->method('getList');

        $payload = $this->statusPayload(['installed' => true, 'enabled' => true, 'available' => false], $gateway);

        self::assertArrayHasKey('status', $payload);
        self::assertArrayNotHasKey('menus', $payload);
        self::assertArrayNotHasKey('store_views', $payload);
    }

    public function testMenuDetailsAreShownWhenTheFeatureIsAvailable(): void
    {
        $gateway = $this->createMock(MenuGatewayInterface::class);
        $gateway->expects(self::once())->method('getList')->willReturn([]);

        $payload = $this->statusPayload(['installed' => true, 'enabled' => true, 'available' => true], $gateway);

        $menus = $payload['menus'] ?? null;
        self::assertIsArray($menus);
        self::assertSame(0, $menus['total'] ?? null);
    }

    /**
     * @param array<string, bool> $status
     * @param MenuGatewayInterface $gateway
     * @return array<string, mixed>
     */
    private function statusPayload(array $status, MenuGatewayInterface $gateway): array
    {
        $features = $this->createMock(FeatureCheckerInterface::class);
        $features->method('getStatus')->willReturn($status + ['unavailable_reason' => null]);
        $components = $this->createMock(ComponentProvider::class);
        $components->method('getComponents')->willReturn([]);
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getStores')->willReturn([]);

        $tool = new MenuStatus(
            $features,
            $gateway,
            $components,
            $stores,
            $this->createMock(ScopeConfigInterface::class)
        );
        $text = $tool->execute([])->getContent()[0]['text'] ?? '';
        $decoded = json_decode(is_string($text) ? $text : '', true);
        self::assertIsArray($decoded);
        return $decoded;
    }
}
