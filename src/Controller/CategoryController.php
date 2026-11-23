<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\CategoryService;
use App\Entity\Category;
use App\Form\CategoryType;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CategoryController extends AbstractController
{
    public function __construct(
        private CategoryService $categoryService
    )  {}

    #[Route(path:'/categories', name: 'app_categories')]
    #[IsGranted('IS_AUTHENTICATED_FULLY', message: 'Vous devez être connecté pour accéder à cette page.')]
    public function showAllCategories(): Response
    {
        //Récupération de toutes les catégories de la BDD
        $categories = $this->categoryService->getCategories();

        return $this->render('category/show_all_categories.html.twig',[
            'categories' => $categories,
        ]);
    }

    #[Route(path:'/category/new', name:'app_category_new', methods:["GET", "POST"])]
    public function new(Request $request):Response
    {
        $category = new Category();

        $form = $this->createForm(CategoryType::class, $category);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->categoryService->saveCategory($category);
            $msg = 'Catégorie enregistrée avec succès.';

            $this->addFlash('notice', $msg);

            return $this->redirectToRoute('app_category_new');
        }

        return $this->render('category/category_new.html.twig', [
            'form'=> $form
        ]);
    }

    #[Route(path:'/category/{id}/edit', name:'app_category_edit' , methods:["GET", "POST"])]
    public function edit(int $id, Request $request): Response
    {
        $category = $this->categoryService->getCategoryById($id);

        if (!$category) {
            throw $this->createNotFoundException('Catégorie non trouvée');
        }

        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->categoryService->saveCategory($category);
            $msg = 'Catégorie enregistrée avec succès.';

            $this->addFlash('notice', $msg);

            return $this->redirectToRoute('app_categories');
        }
        return $this->render('category/category_edit.html.twig', [
            'form' => $form
        ]);
    }
}
