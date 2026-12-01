<?php

declare(strict_types=1);

namespace Mural;

/**
 * Limpeza e validação de entrada. A saída é escapada no JSON (flags JSON_HEX_*)
 * e o front-end nunca injeta HTML vindo da API.
 */
final class Validacao
{
    public const TITULO_MIN = 5;
    public const TITULO_MAX = 120;
    public const DESCRICAO_MAX = 2000;
    public const AUTOR_MAX = 60;
    public const COMENTARIO_MIN = 2;
    public const COMENTARIO_MAX = 1000;

    /** Remove caracteres de controle e espaços nas pontas. Quebras de linha só se $multilinha. */
    public static function limpar(string $texto, bool $multilinha = false): string
    {
        if (!mb_check_encoding($texto, 'UTF-8')) {
            return '';
        }
        $texto = str_replace("\r\n", "\n", $texto);
        $padrao = $multilinha ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u';
        $texto = preg_replace($padrao, $multilinha ? '' : ' ', $texto) ?? '';
        if ($multilinha) {
            $texto = preg_replace("/\n{3,}/", "\n\n", $texto) ?? $texto;
        }

        return trim($texto);
    }

    /** @return array<string, string> campo => problema */
    public static function ideia(string $titulo, string $descricao, string $autor): array
    {
        $problemas = [];
        $tamanho = mb_strlen($titulo);
        if ($tamanho < self::TITULO_MIN || $tamanho > self::TITULO_MAX) {
            $problemas['titulo'] = sprintf('O título precisa ter entre %d e %d caracteres.', self::TITULO_MIN, self::TITULO_MAX);
        }
        if (mb_strlen($descricao) > self::DESCRICAO_MAX) {
            $problemas['descricao'] = sprintf('A descrição pode ter no máximo %d caracteres.', self::DESCRICAO_MAX);
        }
        if (mb_strlen($autor) > self::AUTOR_MAX) {
            $problemas['autor'] = sprintf('O nome pode ter no máximo %d caracteres.', self::AUTOR_MAX);
        }

        return $problemas;
    }

    /** @return array<string, string> */
    public static function comentario(string $texto, string $autor): array
    {
        $problemas = [];
        $tamanho = mb_strlen($texto);
        if ($tamanho < self::COMENTARIO_MIN || $tamanho > self::COMENTARIO_MAX) {
            $problemas['texto'] = sprintf('O comentário precisa ter entre %d e %d caracteres.', self::COMENTARIO_MIN, self::COMENTARIO_MAX);
        }
        if (mb_strlen($autor) > self::AUTOR_MAX) {
            $problemas['autor'] = sprintf('O nome pode ter no máximo %d caracteres.', self::AUTOR_MAX);
        }

        return $problemas;
    }
}
