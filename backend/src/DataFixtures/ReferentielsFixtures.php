<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\TypePiece;
use App\Entity\TypeStockage;
use App\Enum\Climat;
use App\Enum\FamilleCategorie;
use App\Enum\ZoneTenue;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Listes fixes du site (modele-donnees.md, section 6) : types de pièces, types de stockages, catégories.
 */
class ReferentielsFixtures extends Fixture implements FixtureGroupInterface
{
    public const TYPES_PIECES = ['Chambre', 'Salon', 'Bureau', 'Cuisine', 'Entrée', 'Salle de bain', 'Dressing', 'Cave ou grenier', 'Autre'];
    public const TYPES_STOCKAGES = ['Armoire', 'Penderie', 'Commode', 'Tiroir', 'Étagère', 'Placard', 'Bibliothèque', 'Boîte', 'Autre'];

    /** Nom, famille, zone de tenue, climat */
    private const CATEGORIES = [
        ['T-shirt', FamilleCategorie::VETEMENT, ZoneTenue::HAUT, Climat::CHAUD],
        ['Top', FamilleCategorie::VETEMENT, ZoneTenue::HAUT, Climat::CHAUD],
        ['Chemise', FamilleCategorie::VETEMENT, ZoneTenue::HAUT, Climat::TOUS],
        ['Sweat', FamilleCategorie::VETEMENT, ZoneTenue::HAUT, Climat::TOUS],
        ['Pull', FamilleCategorie::VETEMENT, ZoneTenue::HAUT, Climat::FROID],
        ['Gilet', FamilleCategorie::VETEMENT, ZoneTenue::HAUT, Climat::TOUS],
        ['Pantalon', FamilleCategorie::VETEMENT, ZoneTenue::BAS, Climat::TOUS],
        ['Jean', FamilleCategorie::VETEMENT, ZoneTenue::BAS, Climat::TOUS],
        ['Short', FamilleCategorie::VETEMENT, ZoneTenue::BAS, Climat::CHAUD],
        ['Jupe', FamilleCategorie::VETEMENT, ZoneTenue::BAS, Climat::TOUS],
        ['Robe', FamilleCategorie::VETEMENT, ZoneTenue::UNE_PIECE, Climat::TOUS],
        ['Combinaison', FamilleCategorie::VETEMENT, ZoneTenue::UNE_PIECE, Climat::TOUS],
        ['Costume', FamilleCategorie::VETEMENT, ZoneTenue::UNE_PIECE, Climat::TOUS],
        ['Veste', FamilleCategorie::VETEMENT, ZoneTenue::COUCHE_EXTERIEURE, Climat::TOUS],
        ['Manteau', FamilleCategorie::VETEMENT, ZoneTenue::COUCHE_EXTERIEURE, Climat::FROID],
        ['Doudoune', FamilleCategorie::VETEMENT, ZoneTenue::COUCHE_EXTERIEURE, Climat::FROID],
        ['Imperméable', FamilleCategorie::VETEMENT, ZoneTenue::COUCHE_EXTERIEURE, Climat::PLUIE],
        ['Baskets', FamilleCategorie::VETEMENT, ZoneTenue::CHAUSSURES, Climat::TOUS],
        ['Bottes', FamilleCategorie::VETEMENT, ZoneTenue::CHAUSSURES, Climat::FROID],
        ['Sandales', FamilleCategorie::VETEMENT, ZoneTenue::CHAUSSURES, Climat::CHAUD],
        ['Chaussures de ville', FamilleCategorie::VETEMENT, ZoneTenue::CHAUSSURES, Climat::TOUS],
        ['Montre', FamilleCategorie::ACCESSOIRE, ZoneTenue::ACCESSOIRE, Climat::TOUS],
        ['Sac', FamilleCategorie::ACCESSOIRE, ZoneTenue::ACCESSOIRE, Climat::TOUS],
        ['Bijou', FamilleCategorie::ACCESSOIRE, ZoneTenue::ACCESSOIRE, Climat::TOUS],
        ['Ceinture', FamilleCategorie::ACCESSOIRE, ZoneTenue::ACCESSOIRE, Climat::TOUS],
        ['Écharpe', FamilleCategorie::ACCESSOIRE, ZoneTenue::ACCESSOIRE, Climat::FROID],
        ['Bonnet', FamilleCategorie::ACCESSOIRE, ZoneTenue::ACCESSOIRE, Climat::FROID],
        ['Casquette', FamilleCategorie::ACCESSOIRE, ZoneTenue::ACCESSOIRE, Climat::CHAUD],
        ['Lunettes de soleil', FamilleCategorie::ACCESSOIRE, ZoneTenue::ACCESSOIRE, Climat::CHAUD],
        ['Livre', FamilleCategorie::LIVRE, null, Climat::TOUS],
        ['Bande dessinée', FamilleCategorie::LIVRE, null, Climat::TOUS],
        ['Manga', FamilleCategorie::LIVRE, null, Climat::TOUS],
        ['Vinyle', FamilleCategorie::VINYLE, null, Climat::TOUS],
        ['Jeu', FamilleCategorie::AUTRE, null, Climat::TOUS],
        ['Décoration', FamilleCategorie::AUTRE, null, Climat::TOUS],
        ['Autre', FamilleCategorie::AUTRE, null, Climat::TOUS],
    ];

    public static function getGroups(): array
    {
        return ['base', 'demo'];
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::TYPES_PIECES as $position => $nom) {
            $type = (new TypePiece())->setNom($nom)->setPosition($position);
            $manager->persist($type);
            $this->addReference('type-piece-'.$nom, $type);
        }
        foreach (self::TYPES_STOCKAGES as $position => $nom) {
            $type = (new TypeStockage())->setNom($nom)->setPosition($position);
            $manager->persist($type);
            $this->addReference('type-stockage-'.$nom, $type);
        }
        foreach (self::CATEGORIES as [$nom, $famille, $zone, $climat]) {
            $categorie = (new Categorie())->setNom($nom)->setFamille($famille)->setZoneTenue($zone)->setClimat($climat);
            $manager->persist($categorie);
            $this->addReference('categorie-'.$nom, $categorie);
        }

        $manager->flush();
    }
}
