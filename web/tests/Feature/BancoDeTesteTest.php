<?php

// Trava de segurança: se alguém mexer no TestCase e os testes passarem a usar o banco de desenvolvimento,
// o RefreshDatabase apagaria os dados dele. Este teste falha antes disso virar surpresa.
it('roda sempre no banco de teste, nunca no de desenvolvimento', function () {
    expect(config('database.connections.'.config('database.default').'.database'))->toBe('posobra_hub_teste');
});
