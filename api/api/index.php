<?php

declare(strict_types=1);

/*
 * Ponto de entrada na Vercel (runtime comunitário vercel-php).
 * A Vercel exige que as funções fiquem na pasta "api/" do projeto; como o
 * projeto da API na Vercel usa "api/" do repositório como raiz, este arquivo
 * fica em api/api/index.php e só repassa tudo para o Slim.
 */

require __DIR__ . '/../public/index.php';
