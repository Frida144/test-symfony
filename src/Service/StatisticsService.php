<?php

namespace App\Service;

use App\DTO\DashboardStatsDTO;
use App\Repository\BookRepository;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;

class StatisticsService
{
    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly CategoryRepository $categoryRepository,
        private readonly UserRepository $userRepository,
    ) {}

    public function getDashboardStats(): DashboardStatsDTO
    {
        $totalBooks = $this->bookRepository->countBooks();
        $reservedBooks = $this->bookRepository->countReservedBooks();
        $countReservations = $this->bookRepository->countReservations();
        $countUnreservedBooks = $this->bookRepository->countUnreservedBooks();
        $countBooksByCategory = $this->bookRepository->countBooksByCategory();
        $findTopReservedBooks = $this->bookRepository->findTopReservedBooks();

        $totalUsers = $this->userRepository->countUsers();
        $totalCategories = $this->categoryRepository->countCategories();

        $reservationRate = $totalBooks > 0 ? ($reservedBooks / $totalBooks) * 100 : 0.0;

        $booksByCategory = array_map(function ($item) {
            return [
                'category' => $item['category'],
                'total' => (int) $item['total'],
            ];
        }, $countBooksByCategory);

        return new DashboardStatsDTO(
            totalBooks: $totalBooks,
            reservedBooks: $reservedBooks,
            unreservedBooks: $countUnreservedBooks,
            totalReservations: $countReservations,
            totalUsers: $totalUsers,
            totalCategories: $totalCategories,
            reservationRate: $reservationRate,
            booksByCategory: $booksByCategory,
            topReservedBooks: array_map(function ($item) {
                return [
                    'id' => (int) $item['id'],
                    'title' => $item['title'],
                    'total' => (int) $item['total'],
                ];
            }, $findTopReservedBooks),
        );
    }
}