<?php

namespace App\Repository;

use App\Entity\Galaxy;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Galaxy>
 */
class GalaxyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Galaxy::class);
    }

    public function chargerCarrousel(): array
    {
        $connexion = $this->getEntityManager()->getConnection();
        $fiches = $connexion->fetchAllAssociative('SELECT title, description, modele FROM galaxy');
        $photosParModele = [];
        $photos = $connexion->iterateAssociative(<<<'SQL'
            SELECT mf.modeles_id, f.filename_disk
            FROM modeles_files mf
            JOIN directus_files f ON f.id = mf.directus_files_id
            WHERE EXISTS (SELECT 1 FROM galaxy g WHERE g.modele = mf.modeles_id)
            ORDER BY length(mf.id), mf.id
            SQL);

        foreach ($photos as $photo) {
            $photosParModele[$photo['modeles_id']][] = ['filename_disk' => $photo['filename_disk']];
        }

        foreach ($fiches as $index => $fiche) {
            $fiches[$index]['files'] = $photosParModele[$fiche['modele']] ?? [];
        }

        return $fiches;
    }
}
