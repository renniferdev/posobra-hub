<?php

/*
|--------------------------------------------------------------------------
| Assinatura do autor
|--------------------------------------------------------------------------
|
| Nome e links exibidos no rodapé (componente x-ui.rodape). Ficam aqui, lidos do .env,
| para não espalhar URLs pelas views. Os valores padrão são os do projeto original.
|
*/

return [
    'nome' => env('AUTOR_NOME', 'Rennifer Teixeira'),
    'portfolio_url' => env('AUTOR_PORTFOLIO_URL', 'https://portifolio-renniferdev.vercel.app/'),
    'github_url' => env('AUTOR_GITHUB_URL', 'https://github.com/renniferdev'),
    'linkedin_url' => env('AUTOR_LINKEDIN_URL', 'https://linkedin.com/in/rennifer-amilton-teixeira-08983219a'),
];
