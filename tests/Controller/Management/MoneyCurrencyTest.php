<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\CardBundle\Tests\Controller\Management;

use c975L\CardBundle\Controller\Management\CardBackCrudController;
use c975L\CardBundle\Controller\Management\CardSkinCrudController;
use c975L\CardBundle\Service\BackStyles;
use c975L\CardBundle\Service\CardCatalog;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

// The site's currency is stored in lower case, as Stripe takes it: the price fields hand EasyAdmin its ISO code in upper case, or the screens answer 500
class MoneyCurrencyTest extends TestCase
{
    use CrudFieldsTrait;

    public function testThePricesTakeTheCurrencyInUpperCase(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn('eur');
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $catalog = new CardCatalog([], [], $configService);

        foreach ([new CardBackCrudController($configService, $translator, $catalog, new BackStyles([])), new CardSkinCrudController($configService, $translator, $catalog)] as $controller) {
            $this->assertSame('EUR', $this->fieldsOf($controller, Crud::PAGE_INDEX)['price']->getAsDto()->getCustomOption(MoneyField::OPTION_CURRENCY));
        }
    }
}
