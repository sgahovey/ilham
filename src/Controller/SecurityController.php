<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class SecurityController extends AbstractController
{
    #[Route('/logout', name: 'app_logout')]
    public function logout(): Response
    {
        // Cette méthode peut rester vide car elle sera interceptée par le système de sécurité
        throw new \LogicException('Cette méthode peut rester vide car elle sera interceptée par le système de sécurité.');
    }
}