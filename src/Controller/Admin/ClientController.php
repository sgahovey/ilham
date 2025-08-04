<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/clients')]
class ClientController extends AbstractController
{
    #[Route('/', name: 'admin_clients_index')]
    public function index(): Response
    {
        return new Response('Liste des clients - En cours de développement');
    }

    #[Route('/new', name: 'admin_clients_new')]
    public function new(): Response
    {
        return new Response('Nouveau client - En cours de développement');
    }

    #[Route('/{id}', name: 'admin_clients_show')]
    public function show(int $id): Response
    {
        return new Response('Détails du client ' . $id . ' - En cours de développement');
    }

    #[Route('/{id}/edit', name: 'admin_clients_edit')]
    public function edit(int $id): Response
    {
        return new Response('Édition du client ' . $id . ' - En cours de développement');
    }
}