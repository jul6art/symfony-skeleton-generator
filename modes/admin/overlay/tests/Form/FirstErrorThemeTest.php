<?php

declare(strict_types=1);

namespace App\Tests\Form;

use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraints\NotBlank;
use Twig\Environment;

use function dirname;
use function explode;
use function file_get_contents;
use function preg_match;
use function sprintf;

/**
 * Le thème de formulaire du projet, après un refus : chaque formulaire monte `form--first-error`
 * (`assets/controllers/form/first_error_controller.js`), qui met le curseur dans le premier champ en erreur au lieu de
 * `<body>`, et un champ en erreur DÉSIGNE son message (`aria-describedby`), annoncé (`role="alert"`) — sans ce lien, un
 * lecteur d'écran disait « invalide » sans dire pourquoi.
 */
#[CoversNothing]
final class FirstErrorThemeTest extends KernelTestCase
{
    public function testEveryFormMountsTheFirstErrorController(): void
    {
        self::assertMatchesRegularExpression('/<form[^>]*\sdata-controller="form--first-error"/', $this->render($this->form()));
        $controller = dirname(__DIR__, 2).'/assets/controllers/form/first_error_controller.js';
        self::assertFileExists($controller);
        // Un renvoi vers core-bundle : si le bundle déplaçait son contrôleur, AssetMapper n'en dirait rien qu'à l'écran.
        self::assertSame(1, preg_match("/from '([^']+)'/", (string) file_get_contents($controller), $import));
        self::assertFileExists(dirname($controller).'/'.($import[1] ?? ''));
    }

    public function testTheControllerACallerMountsIsKept(): void
    {
        $html = $this->render($this->form(), "{{ form_start(form, {attr: {'data-controller': 'probe'}}) }}{{ form_end(form) }}");

        self::assertMatchesRegularExpression('/<form[^>]*\sdata-controller="probe form--first-error"/', $html);
    }

    public function testAnInvalidFieldPointsToItsAnnouncedMessage(): void
    {
        $form = $this->form();
        $form->submit(['name' => '']);
        $crawler = new Crawler($this->render($form, '{{ form_row(form.name) }}'));

        $field = $crawler->filter('#probe_name');
        self::assertSame('true', $field->attr('aria-invalid'));
        $describedBy = (string) $field->attr('aria-describedby');
        self::assertNotSame('', $describedBy, 'Le champ en erreur ne désigne pas son message.');
        $message = $crawler->filter('#'.explode(' ', $describedBy)[0]);
        self::assertSame(1, $message->count(), sprintf('« %s » est désigné et absent.', $describedBy));
        self::assertNotSame('', trim($message->text()));
        self::assertSame(1, $message->closest('[role="alert"]')?->count(), "Le message n'est pas annoncé.");
    }

    /** @return FormInterface<array<string, mixed>|null> */
    private function form(): FormInterface
    {
        self::bootKernel();
        $factory = self::getContainer()->get('form.factory');
        self::assertInstanceOf(FormFactoryInterface::class, $factory);

        return $factory->createNamed('probe', FormType::class, null, ['csrf_protection' => false])
            ->add('name', TextType::class, ['constraints' => [new NotBlank()]]);
    }

    /** @param FormInterface<array<string, mixed>|null> $form */
    private function render(FormInterface $form, string $template = '{{ form_start(form) }}{{ form_end(form) }}'): string
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        return $twig->createTemplate($template)->render(['form' => $form->createView()]);
    }
}
