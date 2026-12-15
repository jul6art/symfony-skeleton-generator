<?php

declare(strict_types=1);

namespace App\Tests\Form;

use App\Entity\User;
use App\Form\ChangePasswordFormType;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

use function array_map;
use function iterator_to_array;

/**
 * Le mot de passe actuel, au changement de mot de passe : une faute, un message. `NotBlank` et `UserPassword` côte à
 * côte donnaient DEUX messages au champ laissé vide (« obligatoire » et « ne correspond pas ») ; `Sequentially` ne
 * laisse juger `UserPassword` que ce qui a été tapé.
 *
 * Sans base de données : le compte n'existe qu'en mémoire, connecté par son jeton.
 */
#[CoversClass(ChangePasswordFormType::class)]
final class ChangePasswordFormTypeTest extends KernelTestCase
{
    private const string CURRENT = 'le-mot-de-passe-actuel';

    public function testAnEmptyCurrentPasswordGetsOneMessage(): void
    {
        self::assertSame(['password.not_blank'], $this->currentPasswordErrors(''));
    }

    public function testAWrongCurrentPasswordGetsOneMessage(): void
    {
        self::assertSame(['password.current_invalid'], $this->currentPasswordErrors('pas-le-bon'));
    }

    public function testTheRightCurrentPasswordPasses(): void
    {
        self::assertSame([], $this->currentPasswordErrors(self::CURRENT));
    }

    /**
     * @return list<string> les messages (leurs clés) du champ « mot de passe actuel »
     */
    private function currentPasswordErrors(string $typed): array
    {
        self::bootKernel();
        $container = self::getContainer();

        $user = new User();
        $user->setEmail('someone@example.test');
        $hasher = $container->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, self::CURRENT));
        $tokens = $container->get('security.token_storage');
        self::assertInstanceOf(TokenStorageInterface::class, $tokens);
        $tokens->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));

        $factory = $container->get('form.factory');
        self::assertInstanceOf(FormFactoryInterface::class, $factory);
        $form = $factory->create(ChangePasswordFormType::class, null, ['csrf_protection' => false, 'current_user' => $user]);
        $form->submit(['currentPassword' => $typed], false);

        /** @var list<FormError> $errors */
        $errors = iterator_to_array($form->get('currentPassword')->getErrors(), false);

        return array_map(static fn (FormError $error): string => $error->getMessageTemplate(), $errors);
    }
}
