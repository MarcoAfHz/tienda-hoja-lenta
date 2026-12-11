<?php

namespace App\Controller;

use App\Entity\Usuario;
use App\Form\RegistroType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SeguridadController extends AbstractController
{
    #[Route('/entrar', name: 'login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $autenticacion): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('inicio');
        }

        return $this->render('seguridad/login.html.twig', [
            'ultimo_email' => $autenticacion->getLastUsername(),
            'error' => $autenticacion->getLastAuthenticationError(),
        ]);
    }

    #[Route('/salir', name: 'logout', methods: ['GET'])]
    public function logout(): never
    {
        // Lo intercepta el firewall (security.yaml). Este método no llega a ejecutarse.
        throw new \LogicException('Lo gestiona el firewall.');
    }

    #[Route('/registro', name: 'registro', methods: ['GET', 'POST'])]
    public function registro(Request $request, UserPasswordHasherInterface $hasher, EntityManagerInterface $em, Security $security): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('inicio');
        }

        $usuario = new Usuario();
        $form = $this->createForm(RegistroType::class, $usuario);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $usuario->setPassword($hasher->hashPassword($usuario, $form->get('contrasena')->getData()));
            $em->persist($usuario);
            $em->flush();

            // Se inicia sesión directamente para que pueda seguir con la compra.
            $respuesta = $security->login($usuario, 'form_login', 'main');
            $this->addFlash('exito', sprintf('Bienvenido/a, %s. Ya tienes cuenta en Hoja Lenta.', $usuario->getNombreCorto()));

            return $respuesta ?? $this->redirectToRoute('inicio');
        }

        return $this->render('seguridad/registro.html.twig', ['form' => $form], new Response(status: $form->isSubmitted() ? 422 : 200));
    }
}
