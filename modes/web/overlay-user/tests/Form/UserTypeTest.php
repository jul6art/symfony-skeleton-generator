<?php

declare(strict_types=1);

namespace App\Tests\Form;

use App\Form\UserType;
use Jul6Art\AuthBundle\Entity\User;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Une adresse effacée sur la fiche d'un compte est REFUSÉE (`NotBlank`, 422), elle ne fait plus répondre 500 :
 * `setEmail(string)` recevait `null` avant toute contrainte.
 *
 * Sans base de données : la soumission seule prouve qu'il n'y a plus d'exception, puis la contrainte de la propriété
 * se vérifie à part — celle de la classe (`UniqueEntity`) interrogerait la base.
 */
#[CoversClass(UserType::class)]
final class UserTypeTest extends KernelTestCase
{
    public function testAnEmptiedAddressIsRefusedNotAServerError(): void
    {
        self::bootKernel();
        $factory = self::getContainer()->get('form.factory');
        self::assertInstanceOf(FormFactoryInterface::class, $factory);
        $validator = self::getContainer()->get('validator');
        self::assertInstanceOf(ValidatorInterface::class, $validator);

        $user = new User();
        $user->setEmail('someone@example.test');
        $form = $factory->create(UserType::class, $user, ['csrf_protection' => false, 'validation_groups' => false]);
        $form->submit(['email' => ''], false);

        self::assertTrue($form->isSubmitted());
        self::assertSame('', $user->getEmail());
        self::assertGreaterThan(0, $validator->validateProperty($user, 'email')->count(), 'Une adresse vide doit être refusée.');
    }
}
