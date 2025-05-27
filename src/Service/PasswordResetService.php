<?php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

class PasswordResetService
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * Resets the password for a user based on their email.
     *
     * @param string $email The user's email
     * @param string $entityClass The entity class (e.g., App\Entity\Prof::class)
     * @param string $emailField The field name for email in the entity
     * @param string $passwordField The field name for password in the entity
     * @return array ['success' => bool, 'message' => string, 'newPassword' => string|null]
     */
    public function resetPassword(string $email, string $entityClass, string $emailField = 'email', string $passwordField = 'password'): array
    {
        /** @var EntityRepository $repository */
        $repository = $this->entityManager->getRepository($entityClass);
        $user = $repository->findOneBy([$emailField => $email]);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'No account found with this email.',
                'newPassword' => null,
            ];
        }

        // Generate a new random password (8 characters, alphanumeric)
        $newPassword = $this->generateRandomPassword(8);
        $setter = 'set' . ucfirst($passwordField);
        if (method_exists($user, $setter)) {
            $user->$setter($newPassword);
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            return [
                'success' => true,
                'message' => 'Password reset successfully.',
                'newPassword' => $newPassword,
            ];
        }

        return [
            'success' => false,
            'message' => 'Error updating password.',
            'newPassword' => null,
        ];
    }

    /**
     * Generates a random alphanumeric password.
     *
     * @param int $length The length of the password
     * @return string The generated password
     */
    private function generateRandomPassword(int $length): string
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= $characters[random_int(0, strlen($characters) - 1)];
        }
        return $password;
    }
}