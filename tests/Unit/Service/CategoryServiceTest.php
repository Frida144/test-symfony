<?php

namespace App\Tests\Unit\Service;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use App\Service\CategoryService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class CategoryServiceTest extends TestCase
{
    public function testGetCategoriesReturnsAllCategories(): void
    {
        $category1 = (new Category())->setName('Lire');
        $category2 = (new Category())->setName('Écrire');

        $repository = $this->createStub(CategoryRepository::class);
        $repository->method('findAll')->willReturn([$category1, $category2]);

        $em = $this->createStub(EntityManagerInterface::class);

        $service = new CategoryService($repository, $em);

        $actual = $service->getCategories();

        self::assertCount(2, $actual);
        self::assertSame([$category1, $category2], $actual);
    }
}
