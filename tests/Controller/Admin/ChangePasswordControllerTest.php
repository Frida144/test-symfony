<?php

namespace App\Tests\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Recette fonctionnelle du TP « modifier le mot de passe d'un utilisateur ».
 * Les comptes sont créés dans la base de test : aucune donnée réelle.
 */
final class ChangePasswordControllerTest extends WebTestCase
{
    private const OLD_PASSWORD = 'ancien-motdepasse-test';
    private const NEW_PASSWORD = 'nouveau-motdepasse-test';

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private UserPasswordHasherInterface $hasher;
    private User $admin;
    private User $target;
    private User $witness;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->hasher = $container->get(UserPasswordHasherInterface::class);

        $this->em->createQuery('DELETE FROM '.User::class.' u')->execute();

        $this->admin = $this->createUser('admin@test.local', ['ROLE_ADMIN']);
        $this->target = $this->createUser('cible@test.local', []);
        $this->witness = $this->createUser('temoin@test.local', []);
        $this->em->flush();
    }

    public function testAdminSeesCustomPageForTargetAccount(): void
    {
        $this->client->loginUser($this->admin);
        $crawler = $this->client->request('GET', $this->url($this->target));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'cible@test.local');
        self::assertCount(2, $crawler->filter('input[type=password]'));
        self::assertSame('post', strtolower($crawler->filter('form[name=change_password]')->attr('method')));
        self::assertCount(1, $crawler->filter('input[type=hidden][name="change_password[_token]"]'));
        // Ni le mot de passe ni son hash ne sont affichés.
        self::assertStringNotContainsString($this->target->getPassword(), $this->client->getResponse()->getContent());
        self::assertStringNotContainsString(self::OLD_PASSWORD, $this->client->getResponse()->getContent());
    }

    public function testCancelLinkGoesBackToUserList(): void
    {
        $this->client->loginUser($this->admin);
        $crawler = $this->client->request('GET', $this->url($this->target));

        $this->client->click($crawler->selectLink('Annuler')->link());

        self::assertResponseIsSuccessful();
        self::assertRouteSame('admin_user_index');
        $this->assertPasswordUnchanged($this->target);
    }

    public function testGetDoesNotChangePassword(): void
    {
        $this->client->loginUser($this->admin);
        $this->client->request('GET', $this->url($this->target));

        $this->assertPasswordUnchanged($this->target);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidSubmissions(): iterable
    {
        yield 'soumission vide' => ['', ''];
        yield 'confirmation différente' => ['motdepasse-long-1', 'motdepasse-long-2'];
        yield 'mot de passe trop court' => ['court', 'court'];
    }

    #[DataProvider('invalidSubmissions')]
    public function testInvalidSubmissionIsRejected(string $first, string $second): void
    {
        $this->client->loginUser($this->admin);
        $crawler = $this->client->request('GET', $this->url($this->target));

        $this->client->submit($crawler->selectButton('Enregistrer')->form(), [
            'change_password[plainPassword][first]' => $first,
            'change_password[plainPassword][second]' => $second,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.invalid-feedback, .form-error-message, .is-invalid');
        $this->assertPasswordUnchanged($this->target);
    }

    public function testInvalidCsrfTokenIsRejected(): void
    {
        $this->client->loginUser($this->admin);
        $crawler = $this->client->request('GET', $this->url($this->target));

        $this->client->submit($crawler->selectButton('Enregistrer')->form(), [
            'change_password[plainPassword][first]' => self::NEW_PASSWORD,
            'change_password[plainPassword][second]' => self::NEW_PASSWORD,
            'change_password[_token]' => 'jeton-altere',
        ]);

        self::assertResponseStatusCodeSame(422);
        $this->assertPasswordUnchanged($this->target);
    }

    public function testValidSubmissionChangesOnlyTargetPassword(): void
    {
        $this->client->loginUser($this->admin);
        $crawler = $this->client->request('GET', $this->url($this->target));

        $this->client->submit($crawler->selectButton('Enregistrer')->form(), [
            'change_password[plainPassword][first]' => self::NEW_PASSWORD,
            'change_password[plainPassword][second]' => self::NEW_PASSWORD,
        ]);

        self::assertResponseRedirects('/admin/user');
        $this->client->followRedirect();
        self::assertSelectorTextContains('#flash-messages', 'cible@test.local');

        $target = $this->reload($this->target);
        self::assertTrue($this->hasher->isPasswordValid($target, self::NEW_PASSWORD), 'Le nouveau mot de passe doit être accepté.');
        self::assertFalse($this->hasher->isPasswordValid($target, self::OLD_PASSWORD), "L'ancien mot de passe doit être refusé.");
        self::assertSame('cible@test.local', $target->getEmail());
        self::assertSame(['ROLE_USER'], $target->getRoles());

        // Compte témoin et compte admin intacts.
        $this->assertPasswordUnchanged($this->witness);
        $this->assertPasswordUnchanged($this->admin);
    }

    public function testRoleUserCannotOpenPage(): void
    {
        $this->client->loginUser($this->witness);
        $this->client->request('GET', $this->url($this->target));

        self::assertResponseStatusCodeSame(403);
    }

    public function testRoleUserCannotPostDirectly(): void
    {
        $this->client->loginUser($this->witness);
        $this->client->request('POST', $this->url($this->target), [
            'change_password' => [
                'plainPassword' => ['first' => self::NEW_PASSWORD, 'second' => self::NEW_PASSWORD],
            ],
        ]);

        self::assertResponseStatusCodeSame(403);
        $this->assertPasswordUnchanged($this->target);
    }

    public function testAnonymousIsRedirectedToLogin(): void
    {
        $this->client->request('GET', $this->url($this->target));
        self::assertResponseRedirects('/login');

        $this->client->request('POST', $this->url($this->target), [
            'change_password' => [
                'plainPassword' => ['first' => self::NEW_PASSWORD, 'second' => self::NEW_PASSWORD],
            ],
        ]);
        self::assertResponseRedirects('/login');
        $this->assertPasswordUnchanged($this->target);
    }

    public function testUnknownIdReturns404(): void
    {
        $this->client->loginUser($this->admin);
        $this->client->request('GET', '/admin/user/999999/change-password');

        self::assertResponseStatusCodeSame(404);
    }

    public function testStandardCreateAndEditStillWork(): void
    {
        $this->client->loginUser($this->admin);

        $crawler = $this->client->request('GET', '/admin/user/new');
        self::assertResponseIsSuccessful();
        self::assertCount(2, $crawler->filter('input[type=password]'), 'La création garde la saisie du mot de passe.');

        $crawler = $this->client->request('GET', '/admin/user/'.$this->target->getId().'/edit');
        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('input[type=password]'), "L'édition standard n'affiche pas le mot de passe.");
    }

    private function createUser(string $email, array $roles): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setRoles($roles)
            ->setFirstname('Test')
            ->setLastname('Test');
        $user->setPassword($this->hasher->hashPassword($user, self::OLD_PASSWORD));
        $this->em->persist($user);

        return $user;
    }

    private function url(User $user): string
    {
        return sprintf('/admin/user/%d/change-password', $user->getId());
    }

    private function reload(User $user): User
    {
        $this->em->clear();

        return $this->em->getRepository(User::class)->find($user->getId());
    }

    private function assertPasswordUnchanged(User $user): void
    {
        self::assertTrue(
            $this->hasher->isPasswordValid($this->reload($user), self::OLD_PASSWORD),
            sprintf('Le mot de passe de %s ne doit pas avoir changé.', $user->getEmail()),
        );
    }
}
