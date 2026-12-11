<?php

namespace App\Security;

use App\Entity\Pedido;
use App\Entity\Usuario;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Un cliente solo puede ver sus propios pedidos. Administración ve todos.
 *
 * @extends Voter<string, Pedido>
 */
class PedidoVoter extends Voter
{
    public const VER = 'PEDIDO_VER';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::VER && $subject instanceof Pedido;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $usuario = $token->getUser();
        if (!$usuario instanceof Usuario) {
            return false;
        }

        if ($usuario->esAdmin() || $subject->getCliente()->getId() === $usuario->getId()) {
            return true;
        }

        $vote?->addReason('El pedido es de otro cliente.');

        return false;
    }
}
