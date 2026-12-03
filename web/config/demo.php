<?php

/*
|--------------------------------------------------------------------------
| Regras da demonstração online (valem só com DEMO_MODE=true)
|--------------------------------------------------------------------------
| Existem para ninguém trancar o acesso de quem está avaliando o projeto.
*/
return [
    // Os 3 usuários de demonstração: não podem ser alterados, ter a senha redefinida nem ser desativados.
    'emails_protegidos' => ['gestor@demo.test', 'atendente@demo.test', 'tecnico@demo.test'],

    // Quantos usuários podem ser criados pela tela "Usuários" enquanto a demo não for resetada (php artisan demo:resetar).
    'limite_usuarios_criados' => (int) env('DEMO_LIMITE_USUARIOS', 20),

    // Rate limit por IP nas ações do sistema (POST /livewire/update): protege a demo pública contra abuso.
    'limite_requisicoes_por_minuto' => (int) env('DEMO_LIMITE_REQUISICOES', 120),

    // Tentativas de login por IP em 10 minutos (somadas às 5 por e-mail + IP que já existem).
    'limite_logins_por_ip' => (int) env('DEMO_LIMITE_LOGINS_IP', 20),
];
