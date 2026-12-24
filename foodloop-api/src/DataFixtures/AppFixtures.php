<?php

namespace App\DataFixtures;

use App\Entity\Etablissement;
use App\Entity\Offre;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\CategorieOffre;
use App\Enum\StatutOffre;
use App\Enum\StatutReservation;
use App\Enum\StatutUser;
use App\Enum\TypeEtablissement;
use App\Enum\TypeOffre;
use App\Enum\Unite;
use App\Security\Roles;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Jeu de données de démonstration. Mot de passe de tous les comptes : « Password123! » */
class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $om): void
    {
        $now = new \DateTimeImmutable();

        $admin = $this->user($om, 'admin@foodloop.tn', 'Administrateur FoodLoop', Roles::ADMIN);

        $boulangerie = $this->user($om, 'boulangerie@foodloop.tn', 'Boulangerie El Medina', Roles::RESTAURANT);
        $e1 = $this->etab($om, $boulangerie, 'Boulangerie El Medina', TypeEtablissement::BOULANGERIE, 'Rue de la Kasbah, Tunis', 36.7985, 10.1702);

        $hotel = $this->user($om, 'hotel@foodloop.tn', 'Hôtel Carthage Palace', Roles::RESTAURANT);
        $e2 = $this->etab($om, $hotel, 'Hôtel Carthage Palace', TypeEtablissement::HOTEL, 'Avenue Habib Bourguiba, Tunis', 36.8007, 10.1815);

        $resto = $this->user($om, 'resto@foodloop.tn', 'Restaurant Dar Zarrouk', Roles::RESTAURANT);
        $e3 = $this->etab($om, $resto, 'Restaurant Dar Zarrouk', TypeEtablissement::RESTAURANT, 'Sidi Bou Saïd', 36.8702, 10.3415);

        $asso = $this->user($om, 'asso@foodloop.tn', 'Association Solidarité Tunis', Roles::ASSOCIATION);
        $this->etab($om, $asso, 'Association Solidarité Tunis', TypeEtablissement::ASSOCIATION, 'Bab Souika, Tunis', 36.8110, 10.1700, '1234567A');

        $assoAttente = $this->user($om, 'asso.attente@foodloop.tn', 'Association Espoir', Roles::ASSOCIATION, StatutUser::EN_ATTENTE);
        $this->etab($om, $assoAttente, 'Association Espoir', TypeEtablissement::ASSOCIATION, 'La Marsa', 36.8782, 10.3247, '7654321B');

        $client = $this->user($om, 'client@foodloop.tn', 'Sami Ben Ali', Roles::CLIENT);

        // --- Offres disponibles ---
        $this->offre($om, $e1, 'Pain du jour (lot de 10)', CategorieOffre::PAIN, 10, Unite::PIECE, TypeOffre::DON, 0, 15, $now->modify('+3 hours'), $now->modify('+1 hour'), $now->modify('+3 hours'));
        $this->offre($om, $e1, 'Assortiment viennoiseries', CategorieOffre::VIENNOISERIE, 12, Unite::PIECE, TypeOffre::VENTE, 4.5, 24, $now->modify('+4 hours'), $now->modify('+2 hours'), $now->modify('+4 hours'));
        $this->offre($om, $e2, 'Buffet petit-déjeuner (surplus)', CategorieOffre::PLAT_CUISINE, 20, Unite::PORTION, TypeOffre::DON, 0, 80, $now->modify('+6 hours'), $now->modify('+2 hours'), $now->modify('+5 hours'), ['gluten', 'lait'], true);
        $this->offre($om, $e3, 'Couscous aux légumes', CategorieOffre::PLAT_CUISINE, 8, Unite::PORTION, TypeOffre::VENTE, 3, 12, $now->modify('+5 hours'), $now->modify('+3 hours'), $now->modify('+5 hours'), ['gluten']);
        $this->offre($om, $e3, 'Fruits et légumes de saison', CategorieOffre::FRUITS_LEGUMES, 6, Unite::KG, TypeOffre::DON, 0, 18, $now->modify('+8 hours'), $now->modify('+4 hours'), $now->modify('+8 hours'));

        // --- Offre réservée (code fixe pour tester la validation du retrait) ---
        $reservee = $this->offre($om, $e1, 'Tartes aux fruits', CategorieOffre::PATISSERIE, 4, Unite::PIECE, TypeOffre::VENTE, 5, 30, $now->modify('+5 hours'), $now->modify('+1 hour'), $now->modify('+4 hours'), [], false, StatutOffre::RESERVEE);
        $r = $this->reservation($om, $reservee, $asso, 'DEMO2345', StatutReservation::ACTIVE);
        $r->setMontant($reservee->montantTotal());

        // --- Historique (retraits validés → statistiques) ---
        foreach ([[$e1, 5.0, Unite::KG, 12.0], [$e2, 15.0, Unite::PORTION, 45.0], [$e3, 3.0, Unite::KG, 9.0], [$e1, 20.0, Unite::PIECE, 30.0]] as $i => [$etab, $qte, $unite, $valeur]) {
            $o = $this->offre($om, $etab, 'Offre passée #'.($i + 1), CategorieOffre::AUTRE, $qte, $unite, TypeOffre::DON, 0, $valeur, $now->modify('-1 day'), $now->modify('-2 days'), $now->modify('-1 day'), [], false, StatutOffre::TERMINEE);
            $h = $this->reservation($om, $o, 0 === $i % 2 ? $asso : $client, 'HIST'.str_pad((string) $i, 4, '0', \STR_PAD_LEFT), StatutReservation::RECUPEREE);
            $h->setDateRetrait($now->modify('-'.(($i * 9) + 2).' days'));
        }

        $om->flush();
    }

    private function user(ObjectManager $om, string $email, string $nom, string $role, StatutUser $statut = StatutUser::ACTIF): User
    {
        $u = (new User())->setEmail($email)->setNom($nom)->setRoles([$role])->setStatut($statut)->setConsentementRgpd(true)->setTelephone('+216 20 000 000');
        $u->setPassword($this->hasher->hashPassword($u, 'Password123!'));
        $om->persist($u);

        return $u;
    }

    private function etab(ObjectManager $om, User $u, string $nom, TypeEtablissement $type, string $adresse, float $lat, float $lng, ?string $numero = null): Etablissement
    {
        $e = (new Etablissement())->setNom($nom)->setType($type)->setAdresse($adresse)->setLatitude($lat)->setLongitude($lng)
            ->setHoraires('Lun–Dim 7h–22h')->setNumeroOfficiel($numero);
        $u->setEtablissement($e);
        $om->persist($e);

        return $e;
    }

    /** @param string[] $allergenes */
    private function offre(ObjectManager $om, Etablissement $e, string $titre, CategorieOffre $cat, float $qte, Unite $unite, TypeOffre $type, float $prix, ?float $valeur, \DateTimeImmutable $expiration, \DateTimeImmutable $debut, \DateTimeImmutable $fin, array $allergenes = [], bool $assoOnly = false, StatutOffre $statut = StatutOffre::DISPONIBLE): Offre
    {
        $o = (new Offre())->setEtablissement($e)->setTitre($titre)->setDescription('Invendu du jour, à récupérer sur place.')
            ->setCategorie($cat)->setQuantite($qte)->setUnite($unite)->setType($type)->setPrix($prix)->setValeurInitiale($valeur)
            ->setDateExpiration($expiration)->setDebutCreneau($debut)->setFinCreneau($fin)->setAllergenes($allergenes)
            ->setReserveeAuxAssociations($assoOnly)->setStatut($statut);
        $om->persist($o);

        return $o;
    }

    private function reservation(ObjectManager $om, Offre $o, User $benef, string $code, StatutReservation $statut): Reservation
    {
        $r = (new Reservation())->setOffre($o)->setBeneficiaire($benef)->setCodeRetrait($code)->setQuantite($o->getQuantite())
            ->setMontant($o->montantTotal())->setStatut($statut);
        $om->persist($r);

        return $r;
    }
}
