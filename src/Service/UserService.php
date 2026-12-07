<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $passwordHasher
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
    public function create(User $user): array {
        if ($this->userRepository->findOneBy(['email' => $user->getEmail()])) {
            return ['type' => 'danger', 'message' => 'Cet email est déjà utilisé'];
        }
        $user->setPassword($this->passwordHasher->hashPassword($user, $user->getPassword()));

        $this->saveUser($user);

        return ['type' => 'success', 'message' => 'L\'utilisateur a été créé avec succès'];
    }

}