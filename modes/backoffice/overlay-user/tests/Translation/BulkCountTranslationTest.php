<?php

declare(strict_types=1);

namespace App\Tests\Translation;

use App\Security\BackofficeLocales;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Translation\TranslatorBagInterface;

use function sprintf;

/**
 * La barre des actions groupées et ses modales disent COMBIEN de lignes sont cochées : datatable-bundle remplace
 * `%count%` par le nombre (`datatable_controller.js`, la barre et `_bulkModalText()`). Les phrases du projet ne le
 * portaient pas : la barre disait « sélectionné(s) », sans nombre.
 */
#[CoversNothing]
final class BulkCountTranslationTest extends KernelTestCase
{
    /** @var list<string> */
    private const array KEYS = [
        'datatable.bulk.selected',
        'datatable.modal.bulk.delete.message',
        'datatable.modal.bulk.activate.message',
        'datatable.modal.bulk.deactivate.message',
    ];

    public function testEveryBulkPhraseCarriesTheCount(): void
    {
        self::bootKernel();
        $translator = self::getContainer()->get('translator');
        self::assertInstanceOf(TranslatorBagInterface::class, $translator);

        foreach (BackofficeLocales::SUPPORTED as $locale) {
            $catalogue = $translator->getCatalogue($locale);
            foreach (self::KEYS as $key) {
                self::assertTrue($catalogue->defines($key, 'javascript'), sprintf('« %s » manque en %s.', $key, $locale));
                self::assertStringContainsString('%count%', $catalogue->get($key, 'javascript'), sprintf('« %s » (%s) ne dit pas combien de lignes.', $key, $locale));
            }
        }
    }
}
