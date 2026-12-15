<?php

declare(strict_types=1);

namespace App\Tests\Form;

use App\Form\RefusedSubmission;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

/** Un formulaire refusé rend à l'entité son état enregistré ; un formulaire accepté n'y touche pas. */
#[CoversClass(RefusedSubmission::class)]
final class RefusedSubmissionTest extends KernelTestCase
{
    public function testARefusedFormRevertsTheEntity(): void
    {
        $entity = new stdClass();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('contains')->willReturn(true);
        $entityManager->expects(self::once())->method('refresh')->with($entity);

        new RefusedSubmission($entityManager)->revert($this->submitted(''), $entity);
    }

    public function testAnAcceptedFormLeavesTheEntityAlone(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('contains')->willReturn(true);
        $entityManager->expects(self::never())->method('refresh');

        new RefusedSubmission($entityManager)->revert($this->submitted('accepted'), new stdClass());
    }

    /** @return FormInterface<mixed> */
    private function submitted(string $name): FormInterface
    {
        self::bootKernel();
        $factory = self::getContainer()->get('form.factory');
        self::assertInstanceOf(FormFactoryInterface::class, $factory);
        $form = $factory->createNamed('probe', FormType::class, null, ['csrf_protection' => false])
            ->add('name', TextType::class, ['constraints' => [new NotBlank()]]);
        $form->submit(['name' => $name]);

        return $form;
    }
}
