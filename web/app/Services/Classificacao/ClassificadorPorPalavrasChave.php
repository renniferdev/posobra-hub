<?php

namespace App\Services\Classificacao;

use App\Enums\PrioridadeChamado;
use Illuminate\Support\Str;

/**
 * Classificação v1: procura palavras-chave no texto (sem IA, previsível e gratuita).
 *
 * - Categoria: ganha a que tiver mais palavras encontradas (empate: a primeira da lista abaixo).
 * - Prioridade: vale a MAIOR prioridade entre as palavras encontradas. Sem nenhuma, fica "média".
 */
class ClassificadorPorPalavrasChave implements ClassificadorDeChamados
{
    /** Nome da categoria (igual ao do CategoriaSeeder) => trechos que indicam essa categoria. */
    private const CATEGORIAS = [
        'Hidráulica' => ['vazamento', 'vazando', 'torneira', 'pia', 'ralo', 'cano', 'encanamento', 'descarga', 'vaso sanitario', 'chuveiro', 'registro', 'esgoto', 'entupid', 'sifao', 'caixa d agua', 'agua'],
        'Elétrica' => ['tomada', 'energia', 'curto', 'disjuntor', 'quadro de luz', 'fiacao', 'fio ', 'luz', 'lampada', 'interruptor', 'choque', 'faisca', 'tomadas'],
        'Impermeabilização' => ['infiltra', 'umidade', 'mofo', 'bolor', 'goteira', 'impermeab', 'molhada', 'manchas de agua'],
        'Esquadrias' => ['porta', 'janela', 'fechadura', 'trinco', 'esquadria', 'vidro', 'persiana', 'macaneta', 'dobradica', 'emperr', 'nao fecha', 'nao abre'],
        'Fissuras e trincas' => ['rachadura', 'fissura', 'trinca', 'rachou', 'trincou', 'rachad'],
        'Revestimento e piso' => ['piso', 'azulejo', 'ceramica', 'revestimento', 'rejunte', 'porcelanato', 'soltando', 'solto', 'estufado', 'quebrado'],
        'Pintura' => ['pintura', 'tinta', 'descascando', 'descascad', 'mancha', 'bolhas', 'repintura', 'retoque'],
    ];

    /** Prioridade => trechos que indicam essa urgência. */
    private const PRIORIDADES = [
        'urgente' => ['infiltra', 'vazamento', 'vazando', 'curto', 'choque', 'faisca', 'cheiro de queimado', 'alagando', 'alagamento', 'risco de queda', 'desabando', 'cheiro de gas'],
        'alta' => ['sem energia', 'sem luz', 'sem agua', 'entupid', 'esgoto', 'rachadura', 'trinca', 'goteira', 'mofo', 'trancada', 'nao abre', 'caindo'],
        'media' => ['porta', 'janela', 'fechadura', 'piso', 'azulejo', 'tomada', 'nao fecha', 'torneira', 'solto', 'soltando', 'quebrado'],
        'baixa' => ['pintura', 'mancha', 'arranh', 'estetic', 'retoque', 'descascando', 'descascad', 'riscos na'],
    ];

    public function classificar(string $descricao): Classificacao
    {
        $texto = $this->normalizar($descricao);
        $palavras = [];

        // Categoria: conta quantos trechos de cada categoria aparecem no texto.
        $melhor = null;
        $melhorPontos = 0;
        foreach (self::CATEGORIAS as $nome => $trechos) {
            $achados = $this->achados($texto, $trechos);
            if (count($achados) > $melhorPontos) {
                $melhor = $nome;
                $melhorPontos = count($achados);
                $palavras = $achados;
            }
        }

        // Prioridade: a mais alta entre as encontradas.
        $prioridade = PrioridadeChamado::Media;
        $pesoAtual = 0;
        foreach (self::PRIORIDADES as $valor => $trechos) {
            $achados = $this->achados($texto, $trechos);
            $candidata = PrioridadeChamado::from($valor);
            if ($achados !== [] && $candidata->peso() > $pesoAtual) {
                $prioridade = $candidata;
                $pesoAtual = $candidata->peso();
                $palavras = array_values(array_unique([...$palavras, ...$achados]));
            }
        }

        return new Classificacao($melhor, $prioridade, array_map('trim', $palavras));
    }

    /** Minúsculas, sem acento e sem pontuação: "Infiltração!" vira "infiltracao". */
    private function normalizar(string $texto): string
    {
        $texto = Str::lower(Str::ascii($texto));

        return ' '.trim(preg_replace('/[^a-z0-9 ]+/', ' ', $texto)).' ';
    }

    /**
     * @param  list<string>  $trechos
     * @return list<string>
     */
    private function achados(string $texto, array $trechos): array
    {
        // O " " antes do trecho exige que ele comece uma palavra ("luz" não casa com "peluzinho").
        return array_values(array_filter($trechos, fn (string $t) => str_contains($texto, ' '.$t)));
    }
}
