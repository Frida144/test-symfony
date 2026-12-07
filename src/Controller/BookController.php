<?php

namespace App\Controller;

use App\Entity\Book;
use App\Form\BookType;
use App\Service\BookService;
use App\Service\CategoryService;
use App\Service\UploadFileService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class BookController extends AbstractController
{
    public function __construct(
        private BookService $bookService,
        private CategoryService $categoryService,
        private UploadFileService $uploadFileService
    )  {}

    #[Route(path: '/books', name: 'app_books')]
    public function index(
        #[MapQueryParameter] string $category = '',
        #[MapQueryParameter] string $date = '',
    ): Response {
        return $this->render('book/index.html.twig', [
            'books' => $this->bookService->getBooksByFilters($category, $date),
            'categories' => $this->categoryService->getCategories(),
            'selectedCategory' => $category,
            'selectedDate' => $date,
        ]);
    }

    #[Route('/books/{id}', name: 'app_book_show', requirements: ['id' => '\d+'])]
    public function show(int $id): Response
    {
        $book = $this->bookService->getBookById($id);
        if (!$book) {
            throw $this->createNotFoundException('Livre non trouvé');
        }
        return $this->render('book/show.html.twig', [
            'book' => $book,
            'categories' => $this->categoryService->getCategories(),
        ]);
    }

    #[Route('/books/search', name: 'app_book_search', methods: ['GET'])]
    public function search(#[MapQueryParameter] string $title = ''): Response
    {

     $books = $this->bookService->searchByTitle($title);

        return $this->render('book/search.html.twig', [
            'books' => $books,
            'title' => $title,
        ]);
    }

    #[Route(path: '/books/recent/{date}', name: 'app_book_recent', requirements: ['date' => '\d{4}-\d{2}-\d{2}'])]
    public function showBooksByAfterPublishAt(string $date): Response 
    {
        $books = $this->bookService->getBooksByAfterPublishAt($date);

        return $this->render('book/index.html.twig', [
            'books' => $books,
            'categories' => $this->categoryService->getCategories(),
            'selectedDate' => $date,
        ]);
    }

    #[Route(path: '/books/category/{categoryName}', name: 'app_book_category')]
    public function findByCategory(string $categoryName): Response
    {
        $books = $this->bookService->getBooksByCategoryName($categoryName);

        return $this->render('book/index.html.twig', [
            'books' => $books,
            'categories' => $this->categoryService->getCategories(),
        ]);
    }

   #[Route(path: '/book/new', name: 'app_book_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER', message: 'Vous devez être connecté pour accéder à cette page.')]
    public function new(Request $request): Response
    {
        $book = new Book();

        $form = $this->createForm(BookType::class, $book);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            //Recuperation de l'image de couverture
            $file = $form->get('cover')->getData();
            if (null != $file) {
                $book->setCover($this->uploadFileService->upload($file));
            }

            $this->bookService->saveBook($book);

            $this->addFlash('success', 'Livre « ' . $book->getTitle() . ' » enregistré avec succès.');

            return $this->redirectToRoute('app_book_show', ['id' => $book->getId()]);
        }

        return $this->render('book/book_new_edit.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route(path: '/books/{id}/edit', name: 'app_book_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, int $id): Response
    {
        $book = $this->bookService->getBookById($id);

        if (!$book) {
            throw $this->createNotFoundException('Livre non trouvé');
        }
        
        $form = $this->createForm(BookType::class, $book,[
            'label_save_edit' => "Editer"
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            //Recuperation de l'image de couverture
            $file = $form->get('cover')->getData();
            if (null != $file) {
                $book->setCover($this->uploadFileService->upload($file));
            }

            $this->bookService->saveBook($book);

            $this->addFlash('notice', 'Le livre ' . $book->getTitle() . ' a été modifié');

            return $this->redirectToRoute('app_book_edit', ["id"=> $id]);
        }

        return $this->render('book/book_new_edit.html.twig', [
            'form'=> $form
        ]); 
    }

    #[Route(path: '/books/{id}/delete', name: 'app_book_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN', message: 'Vous devez être administrateur pour accéder à cette page.')]
    public function delete(Request $request, int $id): Response
    {
        $book = $this->bookService->getBookById($id);
        if(!$book) {
            throw $this->createNotFoundException('Livre non trouvé');
        }

        if ($this->isCsrfTokenValid('delete-book-' .$id, $request->request->get('_token'))){
         $this->bookService->deleteBook($book);
         $this->addFlash('success', 'Le livre a été supprimé avec succès.');
         } else {
            $this->addFlash('danger', 'Jeton invalide, la suppression du livre a échoué.');
         }
        

        return $this->redirectToRoute('app_books');
    }


}