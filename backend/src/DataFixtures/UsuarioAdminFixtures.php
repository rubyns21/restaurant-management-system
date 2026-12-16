<?php
namespace App\DataFixtures;

use App\Entity\Usuario;
use App\Enum\RolUsuarioEnum;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UsuarioAdminFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher) {}

    public function load(ObjectManager $manager): void
    {
        $email = getenv('DEMO_ADMIN_EMAIL') ?: 'admin@example.invalid';
        $password = getenv('DEMO_ADMIN_PASSWORD');
        if (!$password || strlen($password) < 12) {
            throw new \RuntimeException('Define DEMO_ADMIN_PASSWORD con al menos 12 caracteres.');
        }
        $usuario = (new Usuario())->setNombre('Administración de demo')->setEmail($email)->setRol(RolUsuarioEnum::ADMIN);
        $usuario->setContrasena($this->passwordHasher->hashPassword($usuario, $password));
        $manager->persist($usuario);
        $manager->flush();
    }
}
