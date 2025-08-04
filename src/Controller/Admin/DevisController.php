<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/devis')]
class DevisController extends AbstractController
{
    #[Route('/', name: 'admin_devis_index')]
    public function index(): Response
    {
        return new Response('Liste des devis - En cours de développement');
    }

    #[Route('/new', name: 'admin_devis_new')]
    public function new(): Response
    {
        return new Response('Nouveau devis - En cours de développement');
    }
}

#[Route('/admin/factures')]
class FactureController extends AbstractController
{
    #[Route('/', name: 'admin_factures_index')]
    public function index(): Response
    {
        return new Response('Liste des factures - En cours de développement');
    }

    #[Route('/new', name: 'admin_factures_new')]
    public function new(): Response
    {
        return new Response('Nouvelle facture - En cours de développement');
    }
}

#[Route('/admin/calendar')]
class CalendarController extends AbstractController
{
    #[Route('/', name: 'admin_calendar')]
    public function index(): Response
    {
        return new Response('Calendrier - En cours de développement');
    }
}

#[Route('/admin/files')]
class FileController extends AbstractController
{
    #[Route('/', name: 'admin_files')]
    public function index(): Response
    {
        return new Response('Gestion des fichiers - En cours de développement');
    }
}

#[Route('/admin/users')]
class UserController extends AbstractController
{
    #[Route('/', name: 'admin_users_index')]
    public function index(): Response
    {
        return new Response('Gestion des utilisateurs - En cours de développement');
    }
}

#[Route('/admin/settings')]
class SettingsController extends AbstractController
{
    #[Route('/', name: 'admin_settings')]
    public function index(): Response
    {
        return new Response('Paramètres - En cours de développement');
    }
}