<?php

namespace App\Controller\Admin;

use App\Repository\ClientRepository;
use App\Repository\ProjetRepository;
use App\Repository\CollaborateurRepository;
use App\Repository\DevisRepository;
use App\Repository\FactureRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin')]
class DashboardController extends AbstractController
{
    #[Route('/', name: 'admin_dashboard')]
    public function index(
        ClientRepository $clientRepository,
        ProjetRepository $projetRepository,
        CollaborateurRepository $collaborateurRepository,
        DevisRepository $devisRepository,
        FactureRepository $factureRepository
    ): Response {
        // Données de statistiques (pour l'instant avec des données de test)
        $stats = [
            'clients' => [
                'total' => 24,
                'nouveaux' => 3
            ],
            'projets' => [
                'en_cours' => 8,
                'en_retard' => 2
            ],
            'collaborateurs' => [
                'total' => 6,
                'actifs' => 5
            ],
            'chiffre_affaires' => [
                'mensuel' => 45000,
                'evolution' => 12
            ]
        ];

        // Projets récents (données de test)
        $projets_recents = [
            (object) [
                'nom' => 'Site web Entreprise ABC',
                'description' => 'Création d\'un site vitrine moderne et responsive',
                'client' => (object) ['nomEntreprise' => 'ABC Consulting'],
                'statut' => 'en_cours',
                'statutBadgeClass' => 'badge-primary',
                'progression' => 75,
                'dateFinPrevue' => new \DateTime('+5 days'),
                'isRetard' => false
            ],
            (object) [
                'nom' => 'Refonte logo XYZ',
                'description' => 'Modernisation de l\'identité visuelle',
                'client' => (object) ['nomEntreprise' => 'XYZ Corporation'],
                'statut' => 'attente_validation',
                'statutBadgeClass' => 'badge-info',
                'progression' => 95,
                'dateFinPrevue' => new \DateTime('-2 days'),
                'isRetard' => true
            ],
            (object) [
                'nom' => 'Campagne RS Restaurant',
                'description' => 'Stratégie de communication sur les réseaux sociaux',
                'client' => (object) ['nomEntreprise' => 'Le Bistrot Moderne'],
                'statut' => 'en_cours',
                'statutBadgeClass' => 'badge-primary',
                'progression' => 45,
                'dateFinPrevue' => new \DateTime('+10 days'),
                'isRetard' => false
            ]
        ];

        // Notifications (données de test)
        $notifications = [
            (object) [
                'icon' => 'fas fa-exclamation-triangle',
                'title' => 'Projet en retard',
                'message' => 'Le projet "Refonte logo XYZ" a dépassé sa date de livraison',
                'createdAt' => new \DateTime('-2 hours')
            ],
            (object) [
                'icon' => 'fas fa-file-invoice',
                'title' => 'Nouveau devis accepté',
                'message' => 'Le devis DV-2024-0123 a été accepté par ABC Consulting',
                'createdAt' => new \DateTime('-5 hours')
            ],
            (object) [
                'icon' => 'fas fa-user-plus',
                'title' => 'Nouveau collaborateur',
                'message' => 'Marie Dubois a rejoint l\'équipe ILHAM',
                'createdAt' => new \DateTime('-1 day')
            ]
        ];

        // Équipe ILHAM (données de test basées sur la demande du client)
        $equipe_ilham = [
            (object) [
                'prenom' => 'Tamîm',
                'nom' => 'Gangat',
                'fullName' => 'Tamîm Gangat',
                'roleIlham' => 'Fondateur & Formateur',
                'statutEntreprise' => 'Dirigeant'
            ],
            (object) [
                'prenom' => 'Léna',
                'nom' => 'Martin',
                'fullName' => 'Léna Martin',
                'roleIlham' => 'Stratégie & Éditorial',
                'statutEntreprise' => 'Salariée'
            ],
            (object) [
                'prenom' => 'Aurélie',
                'nom' => 'Durand',
                'fullName' => 'Aurélie Durand',
                'roleIlham' => 'Content Creation & Réseaux',
                'statutEntreprise' => 'Salariée'
            ],
            (object) [
                'prenom' => 'Maëlys',
                'nom' => 'Bernard',
                'fullName' => 'Maëlys Bernard',
                'roleIlham' => 'Graphisme & Identité visuelle',
                'statutEntreprise' => 'Freelance'
            ],
            (object) [
                'prenom' => 'Nadim',
                'nom' => 'Balbolia',
                'fullName' => 'Nadim Balbolia',
                'roleIlham' => 'SEO, SEA & Création de sites',
                'statutEntreprise' => 'Indépendant'
            ],
            (object) [
                'prenom' => 'Mouhammad',
                'nom' => 'Dittou',
                'fullName' => 'Mouhammad Dittou',
                'roleIlham' => 'Commercial',
                'statutEntreprise' => 'Salarié'
            ]
        ];

        // Données pour les graphiques (données de test)
        $chart_data = [
            'revenue' => [15000, 18000, 22000, 28000, 35000, 42000, 38000, 45000, 52000, 48000, 55000, 60000],
            'objectives' => [20000, 25000, 30000, 35000, 40000, 45000, 50000, 55000, 60000, 65000, 70000, 75000]
        ];

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats,
            'projets_recents' => $projets_recents,
            'notifications' => $notifications,
            'equipe_ilham' => $equipe_ilham,
            'chart_data' => $chart_data
        ]);
    }

    #[Route('/profile', name: 'admin_profile')]
    public function profile(): Response
    {
        return $this->render('admin/profile.html.twig');
    }

    #[Route('/profile/settings', name: 'admin_profile_settings')]
    public function profileSettings(): Response
    {
        return $this->render('admin/profile_settings.html.twig');
    }
}