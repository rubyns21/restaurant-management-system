<?php
require __DIR__.'/../src/Security/ApiToken.php';
use App\Security\ApiToken;
$tokens = new ApiToken(str_repeat('a',32));
$token = $tokens->issue('demo@example.invalid', 100);
if ($tokens->identifier($token, 101) !== 'demo@example.invalid') throw new RuntimeException('Identidad incorrecta');
foreach ([[$token,3700], [$token.'x',101], ['not.valid',101]] as [$value,$now]) {
    try { $tokens->identifier($value,$now); }
    catch (InvalidArgumentException) { continue; }
    throw new RuntimeException('Se aceptó un token no válido');
}
echo "Pruebas de token correctas\n";
