<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em
    ) {}

    public function getUsers(): array {
        return $this->userRepository->findAll();
    }
    public function getUserById(int $id): ?User {
        return $this->userRepository->find($id);
    }
    public function saveUser(User $user): void {
        $this->em->persist($user);

        $this->em->flush();
    }

}