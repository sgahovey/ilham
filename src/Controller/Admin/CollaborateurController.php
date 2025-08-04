<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/collaborateurs')]
class CollaborateurController extends AbstractController
{
    #[Route('/', name: 'admin_collaborateurs_index')]
    public function index(): Response
    {
        return new Response('Liste des collaborateurs - En cours de développement');
    }

    #[Route('/new', name: 'admin_collaborateurs_new')]
    public function new(): Response
    {
        return new Response('Nouveau collaborateur - En cours de développement');
    }

    #[Route('/{id}', name: 'admin_collaborateurs_show')]
    public function show(int $id): Response
    {
        return new Response('Détails du collaborateur ' . $id . ' - En cours de développement');
    }

    #[Route('/{id}/edit', name: 'admin_collaborateurs_edit')]
    public function edit(int $id): Response
    {
        return new Response('Édition du collaborateur ' . $id . ' - En cours de développement');
    }
}