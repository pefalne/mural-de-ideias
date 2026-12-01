<?php

declare(strict_types=1);

namespace Mural;

/**
 * Token de sessão do administrador: base64url(json) + "." + HMAC-SHA256.
 * Sem estado no servidor; expira pelo campo "exp".
 */
final class Token
{
    public function __construct(private readonly string $segredo)
    {
    }

    public function emitir(int $duracaoSegundos, ?int $agora = null): string
    {
        $agora ??= time();
        $carga = self::b64(json_encode(['papel' => 'admin', 'iat' => $agora, 'exp' => $agora + $duracaoSegundos], JSON_THROW_ON_ERROR));
        return $carga . '.' . self::b64(hash_hmac('sha256', $carga, $this->segredo, true));
    }

    public function valido(string $token, ?int $agora = null): bool
    {
        $partes = explode('.', $token);
        if (count($partes) !== 2) {
            return false;
        }
        [$carga, $assinatura] = $partes;

        $esperada = self::b64(hash_hmac('sha256', $carga, $this->segredo, true));
        if (!hash_equals($esperada, $assinatura)) {
            return false;
        }

        $dados = json_decode((string) base64_decode(strtr($carga, '-_', '+/'), true), true);
        if (!is_array($dados) || ($dados['papel'] ?? null) !== 'admin') {
            return false;
        }

        return (int) ($dados['exp'] ?? 0) > ($agora ?? time());
    }

    private static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
