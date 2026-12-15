<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Entity\User;
use App\Form\UserType;
use App\Security\DefaultRolePermissions;
use App\Security\UserRoles;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Jul6Art\AclBundle\Doctrine\DoctrinePermissionStore;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

use function sprintf;
use function uniqid;

/**
 * Un compte créé par un administrateur a un mot de passe. `required` n'est qu'un attribut HTML : sans contrainte,
 * « Nouvel utilisateur » acceptait un mot de passe VIDE et le contrôleur hachait la chaîne vide — un compte actif créé
 * sans mot de passe. En modification, un champ vide veut toujours dire « inchangé ».
 */
#[CoversClass(UserType::class)]
final class AccountPasswordTest extends WebTestCase
{
    private const string GOOD_PASSWORD = 'un-mot-de-passe-solide';

    private KernelBrowser $client;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($this->entityManager);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $store = static::getContainer()->get(DoctrinePermissionStore::class);
        foreach (DefaultRolePermissions::map() as $role => $permissions) {
            foreach ($permissions as $permission) {
                $store->grantToRole($role, $permission, null);
            }
        }
        $this->entityManager->flush();
        $this->client->loginUser($this->account([UserRoles::ROLE_ADMIN]));
    }

    public function testAnAccountIsNeverCreatedWithoutAPassword(): void
    {
        $this->create('');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('#user_plainPassword[aria-invalid="true"]');
        self::assertNull($this->find('sans-mot-de-passe@example.test'), 'Aucun compte créé.');
    }

    public function testATooShortPasswordIsRefused(): void
    {
        $this->create('court');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('#user_plainPassword[aria-invalid="true"]');
    }

    public function testAnAccountWithAPasswordIsCreatedAndCanUseIt(): void
    {
        $this->create(self::GOOD_PASSWORD);

        self::assertResponseRedirects('/admin/users');
        $user = $this->find('sans-mot-de-passe@example.test');
        self::assertInstanceOf(User::class, $user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($user, self::GOOD_PASSWORD));
    }

    public function testAnEmptyPasswordStillMeansUnchangedOnEdit(): void
    {
        $other = $this->account([]);
        $before = $other->getPassword();

        $crawler = $this->client->request('GET', sprintf('/admin/users/%d/edit', $other->getId()));
        $this->client->submit($crawler->filter('form[name="user"]')->form([
            'user[firstName]' => 'Grace',
            'user[lastName]' => 'Hopper',
            'user[plainPassword]' => '',
        ]));

        self::assertResponseRedirects('/admin/users');
        $this->entityManager->clear();
        self::assertSame($before, $this->entityManager->getRepository(User::class)->find($other->getId())?->getPassword());
    }

    private function create(string $password): void
    {
        $crawler = $this->client->request('GET', '/admin/users/new');
        $this->client->submit($crawler->filter('form[name="user"]')->form([
            'user[firstName]' => 'Ada',
            'user[lastName]' => 'Lovelace',
            'user[email]' => 'sans-mot-de-passe@example.test',
            'user[plainPassword]' => $password,
        ]));
    }

    private function find(string $email): ?User
    {
        $this->entityManager->clear();

        return $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    /**
     * @param list<string> $roles
     */
    private function account(array $roles): User
    {
        $user = new User()
            ->setEmail(sprintf('%s@example.test', uniqid('pwd', false)))
            ->setFirstName('Prénom')
            ->setLastName('Nom')
            ->setPassword('not-a-hash')
            ->setRoles($roles)
            ->setIsActive(true);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
