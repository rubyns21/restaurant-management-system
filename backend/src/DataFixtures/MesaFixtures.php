<?php
namespace App\DataFixtures;
use App\Entity\Mesa;
use App\Enum\ZonaMesaEnum;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class MesaFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        for ($i = 1; $i <= 8; ++$i) {
            $mesa = (new Mesa())->setCodigo('M'.$i)->setCapacidad($i <= 4 ? 2 : 4)->setZona($i <= 4 ? ZonaMesaEnum::SALA : ZonaMesaEnum::TERRAZA);
            $manager->persist($mesa);
        }
        $manager->flush();
    }
}
