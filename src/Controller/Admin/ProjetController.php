<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/projets')]
class ProjetController extends AbstractController
{
    #[Route('/', name: 'admin_projets_index')]
    public function index(): Response
    {
        return new Response('Liste des projets - En cours de développement');
    }

    #[Route('/new', name: 'admin_projets_new')]
    public function new(): Response
    {
        return new Response('Nouveau projet - En cours de développement');
    }

    #[Route('/{id}', name: 'admin_projets_show')]
    public function show(int $id): Response
    {
        return new Response('Détails du projet ' . $id . ' - En cours de développement');
    }

    #[Route('/{id}/edit', name: 'admin_projets_edit')]
    public function edit(int $id): Response
    {
        return new Response('Édition du projet ' . $id . ' - En cours de développement');
    }
}