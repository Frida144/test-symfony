<?php

namespace App\Repository;

use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    public function findByTitle(string $title): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.title LIKE :title')
            ->setParameter('title', '%' . $title . '%')
            ->orderBy('b.title')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findPublishedAfter(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.publishAt  >= :date')
            ->setParameter('date', $date)
            ->orderBy('b.publishAt', 'DESC')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findByCategory(string $categoryName): array
    {
        return $this->createQueryBuilder('b')
            ->innerJoin('b.categories', 'c')
            ->where('c.name = :categoryName')
            ->setParameter('categoryName', $categoryName)
            ->orderBy('b.id')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findByFilters(?int $categoryId, ?\DateTimeImmutable $publishedAfter): array
    {
        $qb = $this->createQueryBuilder('b')
            ->orderBy('b.publishAt', 'DESC');

        if ($categoryId !== null) {
            $qb->innerJoin('b.categories', 'c')
                ->andWhere('c.id = :categoryId')
                ->setParameter('categoryId', $categoryId);
        }

        if ($publishedAfter !== null) {
            $qb->andWhere('b.publishAt >= :date')
                ->setParameter('date', $publishedAfter);
        }

        return $qb->getQuery()->getResult();
    }

    public function countBooks(): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }
    public function countReservedBooks(): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(DISTINCT b.id)')
            ->innerJoin('b.users', 'u')
            ->getQuery()
            ->getSingleScalarResult();
    }
    public function countReservations(): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(u.id)')
            ->innerJoin('b.users', 'u')
            ->getQuery()
            ->getSingleScalarResult();
    }
    public function countUnreservedBooks(): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->leftJoin('b.users', 'u')
            ->andWhere('u.id IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }
    public function countBooksByCategory(): array
    {
        return $this->createQueryBuilder('b')
            ->select('c.name AS category')
            ->addSelect('COUNT(b.id) AS total')
            ->innerJoin('b.categories', 'c')
            ->groupBy('c.id, c.name')
            ->orderBy('total', 'DESC')
            ->addOrderBy('c.name', 'ASC')
            ->getQuery()
            ->getScalarResult();
    }
     public function findTopReservedBooks(int $limit = 5):array
    {
        return $this->createQueryBuilder('b')
            ->select('b.id, b.title')
            ->addSelect('COUNT(u.id) AS total')
            ->innerJoin('b.users', 'u')
            ->groupBy('b.id')
            ->addGroupBy('b.title')
            ->orderBy('total', 'DESC')
            ->addOrderBy('b.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getScalarResult();
    }
}
