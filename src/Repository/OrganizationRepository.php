<?php

namespace App\Repository;

use App\Entity\Organization;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Organization>
 */
class OrganizationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Organization::class);
    }

    public function findByInn(string $inn): ?Organization
    {
        return $this->findOneBy(['inn' => $inn]);
    }

    public function save(Organization $organization, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($organization);

        if ($flush) {
            $em->flush();
        }
    }
}
