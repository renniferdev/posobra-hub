<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonImmutable;

/** Lê as datas dos filtros (vêm da URL, então podem ser lixo). Formato aceito: AAAA-MM-DD. Inválida vira null. */
class DataFiltro
{
    public static function analisar(?string $valor): ?CarbonImmutable
    {
        if ($valor === null || $valor === '' || ! Carbon::hasFormat($valor, 'Y-m-d')) {
            return null;
        }

        try {
            $data = CarbonImmutable::createFromFormat('!Y-m-d', $valor);

            // 2026-02-31 "transborda" para março: só vale se a data lida volta idêntica ao texto.
            return $data && $data->format('Y-m-d') === $valor ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
