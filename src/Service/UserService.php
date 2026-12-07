<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
        private readonly UploadFileService $upload,
    ) {}

    public function getUsers(): array
    {
        return $this->userRepository->findAll();
    }
    public function getUserById(int $id): ?User
    {
        return $this->userRepository->find($id);
    }
    public function saveUser(User $user): void
    {
        $this->em->persist($user);

        $this->em->flush();
    }
    public function create(User $user): array
    {
        if ($this->userRepository->findOneBy(['email' => $user->getEmail()])) {
            return ['type' => 'danger', 'message' => 'Cet email est déjà utilisé'];
        }
        $user->setPassword($this->passwordHasher->hashPassword($user, $user->getPassword()));

        $this->saveUser($user);

        return ['type' => 'success', 'message' => 'L\'utilisateur a été créé avec succès'];
    }
    public function edit(User $user, ?UploadedFile $file = null): array
    {

        $existingUser = $this->userRepository->findOneBy(["email" => $user->getEmail()]);

        if ($existingUser && $existingUser->getId() !== $user->getId()) {
            return ["type" => "danger", "message" => "L'email " . $user->getEmail() . " est déjà utilisé"];
        }
        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return ["type" => "danger", "message" => implode(", ", $errorMessages)];
        }

        if ($file) {
            try {
                $user->setIcon($this->upload->upload($file));
            } catch (FileException $e) {
                return ["type" => "danger", "message" => "Impossible d'enregistrer l'image"];
            }
        }

        $this->saveUser($user);
        return ['type' => 'success', 'message' => 'L\'utilisateur a été modifié avec succès'];
    }
}
