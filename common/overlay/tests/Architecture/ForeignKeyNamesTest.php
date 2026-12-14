<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\JoinColumnMapping;
use Doctrine\ORM\Mapping\ManyToManyOwningSideMapping;
use Doctrine\ORM\Mapping\ToOneOwningSideMapping;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

use function array_any;
use function sprintf;
use function str_starts_with;

/**
 * Toute jointure d'une entité du projet NOMME sa clé étrangère :
 * `#[ORM\JoinColumn(…, foreignKeyName: 'fk_<table>_<champ>')]`.
 *
 * ⚠️ Avec l'API d'éditeur de schéma de DBAL (`use_schema_editor_api: true`, doctrine.yaml, obligatoire en ORM 4.0),
 * l'ORM 3.8 crée les clés étrangères SANS NOM. `make db-diff` écrit alors un `ADD FOREIGN KEY` anonyme, et un
 * `down()` qui tente `DROP FOREIGN KEY ` (MariaDB, MySQL) ou `DROP CONSTRAINT ` (PostgreSQL) sur un nom vide : la
 * migration ne redescend plus. Le comparateur ignorant les noms, `doctrine:schema:validate` reste vert : rien d'autre
 * ne le dit.
 *
 * Une jointure héritée d'un bundle (`#[ORM\MappedSuperclass]`) se nomme sur l'entité du projet, par
 * `#[ORM\AssociationOverrides]` (voir `DatatablePreference` et `UserPermissionOverride` en mode backoffice).
 * Une table de jointure (`ManyToMany`) nomme ses deux clés : `foreignKeyName` et `inverseForeignKeyName` de
 * `#[ORM\JoinTable]`.
 */
#[CoversNothing]
final class ForeignKeyNamesTest extends KernelTestCase
{
    public function testEveryJoinOfTheProjectNamesItsForeignKey(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $unnamed = [];

        foreach ($entityManager->getMetadataFactory()->getAllMetadata() as $metadata) {
            if ($metadata->isMappedSuperclass || !str_starts_with($metadata->getName(), 'App\\')) {
                continue;
            }

            foreach ($metadata->getAssociationMappings() as $field => $mapping) {
                $where = sprintf('%s::$%s', $metadata->getName(), $field);

                if ($mapping instanceof ToOneOwningSideMapping && !self::named(null, $mapping->joinColumns)) {
                    $unnamed[] = $where;
                }

                if ($mapping instanceof ManyToManyOwningSideMapping) {
                    $joinTable = $mapping->joinTable;
                    if (!self::named($joinTable->foreignKeyName, $joinTable->joinColumns)) {
                        $unnamed[] = $where.' (foreignKeyName)';
                    }
                    if (!self::named($joinTable->inverseForeignKeyName, $joinTable->inverseJoinColumns)) {
                        $unnamed[] = $where.' (inverseForeignKeyName)';
                    }
                }
            }
        }

        self::assertSame([], $unnamed, 'Ces jointures laissent leur clé étrangère sans nom : `foreignKeyName` sur leur JoinColumn.');
    }

    /**
     * @param list<JoinColumnMapping> $joinColumns
     */
    private static function named(?string $name, array $joinColumns): bool
    {
        // Une clé composite se nomme sur UNE de ses colonnes : l'ORM refuse qu'elles soient deux à le faire.
        return null !== $name || array_any($joinColumns, static fn (JoinColumnMapping $column): bool => null !== $column->foreignKeyName);
    }
}
