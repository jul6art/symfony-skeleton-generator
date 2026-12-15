<?php

declare(strict_types=1);

namespace App\Tests\Translation;

use App\Security\BackofficeLocales;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Translation\MessageCatalogueInterface;
use Symfony\Component\Translation\TranslatorBagInterface;

use function sprintf;

/**
 * Ce que datatable-bundle (≥ 3.9) passe à DataTables 2 depuis le catalogue `javascript` : le mot accordé au compteur
 * (« sur 1 élément », jamais « 1 éléments ») et les libellés ARIA des en-têtes triables et de la pagination, qui
 * parlaient anglais à un lecteur d'écran sur une page française.
 */
#[CoversNothing]
final class DataTableLanguageTranslationTest extends KernelTestCase
{
    public function testTheCounterAgreesItsWordInEveryLanguage(): void
    {
        foreach (BackofficeLocales::SUPPORTED as $locale) {
            $catalogue = self::catalogue($locale);
            // Zéro est l'affaire de `info_empty`, qui écrit son mot (singulier en français, pluriel en anglais).
            foreach (['datatable.dt.info'] as $key) {
                self::assertStringContainsString('_ENTRIES-TOTAL_', $catalogue->get($key, 'javascript'), sprintf('« %s » (%s) écrit son mot en dur.', $key, $locale));
            }
            foreach (['datatable.dt.entries.one', 'datatable.dt.entries.other'] as $key) {
                self::assertTrue($catalogue->defines($key, 'javascript'), sprintf('« %s » manque en %s.', $key, $locale));
            }
        }
    }

    public function testTheSortHeadersAndThePaginationAreNamedInEveryLanguage(): void
    {
        $keys = ['orderable', 'orderable_reverse', 'orderable_remove', 'paginate.first', 'paginate.previous', 'paginate.next', 'paginate.last', 'paging'];
        foreach (BackofficeLocales::SUPPORTED as $locale) {
            $catalogue = self::catalogue($locale);
            foreach ($keys as $key) {
                self::assertTrue($catalogue->defines('datatable.dt.aria.'.$key, 'javascript'), sprintf('« datatable.dt.aria.%s » manque en %s.', $key, $locale));
            }
            self::assertFalse($catalogue->defines('datatable.dt.aria.sort_ascending', 'javascript'), 'Une clé de DataTables 1.x, que plus rien ne lit.');
        }
    }

    private static function catalogue(string $locale): MessageCatalogueInterface
    {
        self::bootKernel();
        $translator = self::getContainer()->get('translator');
        self::assertInstanceOf(TranslatorBagInterface::class, $translator);

        return $translator->getCatalogue($locale);
    }
}
