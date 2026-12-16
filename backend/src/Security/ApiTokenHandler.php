<?php

namespace App\Security;

use App\Enum\EstadoUsuarioEnum;
use App\Repository\UsuarioRepository;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

final class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(private ApiToken $tokens, private UsuarioRepository $usuarios) {}

    public function getUserBadgeFrom(string $accessToken): UserBadge
    {
        try {
            $identifier = $this->tokens->identifier($accessToken);
            $user = $this->usuarios->findOneBy(['email' => $identifier]);
            if (!$user || $user->getEstado() !== EstadoUsuarioEnum::ACTIVO) {
                throw new \InvalidArgumentException();
            }
            return new UserBadge($identifier, fn () => $user);
        } catch (\InvalidArgumentException) {
            throw new BadCredentialsException('Token no válido o caducado.');
        }
    }
}
