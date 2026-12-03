<?php

namespace Database\Seeders;

use App\Enums\Perfil;
use App\Enums\PrioridadeChamado;
use App\Enums\StatusChamado;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Equipe;
use App\Models\HistoricoChamado;
use App\Models\Unidade;
use App\Models\User;
use App\Models\Vistoria;
use App\Services\Classificacao\ClassificadorPorPalavrasChave;
use App\Services\Sla\CalculadoraSla;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Cria cerca de 300 chamados fictícios nas últimas 8 semanas, com histórico e vistorias.
 * Os textos são escritos como um cliente escreveria. Todos os dados são inventados.
 */
class ChamadoSeeder extends Seeder
{
    private const TOTAL = 300;

    private const VENCENDO_AGORA = 8; // chamados forçados a vencer nas próximas 24 h (para o painel ter o que mostrar)

    /** Categoria => descrições realistas. */
    private const DESCRICOES = [
        'Hidráulica' => [
            'Vazamento embaixo da pia da cozinha, o armário está sempre molhado.',
            'A torneira do banheiro pinga o dia todo e não para mesmo fechando bem.',
            'Vazamento no chuveiro, a água escorre pela parede de trás.',
            'O ralo da área de serviço está entupido e a água volta quando uso a máquina de lavar.',
            'Descarga do vaso sanitário vazando água o tempo todo.',
            'Cheiro de esgoto vindo do ralo do banheiro social.',
            'Registro do chuveiro está duro e escapa água pela haste.',
            'Cano aparente na lavanderia com vazamento na conexão.',
        ],
        'Elétrica' => [
            'Tomada da sala sem energia, já testei com outros aparelhos.',
            'O disjuntor desarma toda vez que ligo o chuveiro elétrico.',
            'Ocorreu um curto ao ligar o micro-ondas e a cozinha ficou sem luz.',
            'Interruptor do quarto está solto da parede e faz faísca.',
            'Duas tomadas do quarto de casal não funcionam.',
            'A luz da varanda não acende mesmo trocando a lâmpada.',
            'Quadro de luz fazendo barulho de estalo quando ligo o ar-condicionado.',
        ],
        'Impermeabilização' => [
            'Infiltração na parede do quarto, apareceu uma mancha grande depois da chuva.',
            'Infiltração no teto do banheiro, pinga água quando o vizinho de cima toma banho.',
            'Mofo e umidade na parede atrás do guarda-roupa.',
            'Goteira na varanda toda vez que chove forte.',
            'Parede da sala úmida e com bolor perto do rodapé.',
            'Infiltração na laje da área de serviço, tinta estufando.',
        ],
        'Esquadrias' => [
            'A porta do quarto não fecha direito, está raspando no batente.',
            'Janela da sala emperrada, não consigo abrir nem fechar.',
            'Fechadura da porta de entrada travando, preciso forçar a chave.',
            'Vidro da janela do banheiro trincado.',
            'Porta da varanda com folga e entrando vento forte.',
            'Trinco da janela do quarto quebrou e não tranca mais.',
            'Persiana do quarto caiu do trilho.',
        ],
        'Fissuras e trincas' => [
            'Rachadura no teto da sala que aumentou nas últimas semanas.',
            'Fissura na parede da cozinha acima da janela.',
            'Trinca em diagonal na parede do quarto, de canto a canto.',
            'Rachadura na parede da varanda perto do guarda-corpo.',
            'Pequenas fissuras no encontro da parede com o teto do corredor.',
        ],
        'Revestimento e piso' => [
            'Piso da sala estufado em uma região perto da porta.',
            'Azulejo do banheiro soltando e caindo no chão.',
            'Cerâmica da cozinha quebrada perto da bancada.',
            'Rejunte do box do banheiro soltando em vários pontos.',
            'Piso do quarto com som oco quando piso, parece solto.',
            'Revestimento da fachada da varanda descolando.',
        ],
        'Pintura' => [
            'Pintura descascando na parede do corredor.',
            'Manchas na pintura do teto da sala, sem sinal de umidade.',
            'Parede da cozinha com bolhas de tinta.',
            'Pintura do quarto com riscos e marcas de retoque mal feito.',
            'Tinta da porta do banheiro descascando.',
        ],
    ];

    /** Categoria => peso (chance relativa de sair no sorteio). */
    private const PESOS = [
        'Hidráulica' => 22, 'Elétrica' => 18, 'Esquadrias' => 16, 'Pintura' => 14,
        'Revestimento e piso' => 12, 'Fissuras e trincas' => 10, 'Impermeabilização' => 8,
    ];

    private const RESULTADOS_CONCLUIDO = [
        'Reparo executado e aprovado pelo cliente.',
        'Problema corrigido. Cliente conferiu e assinou o termo de atendimento.',
        'Serviço concluído sem pendências.',
    ];

    private const RESULTADOS_ANDAMENTO = [
        'Problema confirmado. Reparo agendado para a próxima visita.',
        'Necessário material específico; nova visita será marcada.',
        'Causa identificada, aguardando execução do reparo.',
    ];

    public function run(): void
    {
        $sla = app(CalculadoraSla::class);
        // Sempre o classificador em PHP: o seed não pode depender de rede nem do serviço Python (que pode estar dormindo).
        $classificador = app(ClassificadorPorPalavrasChave::class);

        $categorias = Categoria::all()->keyBy('nome');
        $equipes = Equipe::orderBy('id')->get();
        $unidades = Unidade::whereNotNull('cliente_id')->pluck('id')->all();
        $atendente = User::where('email', 'atendente@demo.test')->firstOrFail();
        $gestor = User::where('email', 'gestor@demo.test')->firstOrFail();
        $tecnicosPorEquipe = User::where('perfil', Perfil::Tecnico->value)->get()->keyBy('equipe_id');

        for ($i = 0; $i < self::TOTAL; $i++) {
            $nomeCategoria = $this->sortearCategoria();
            $categoria = $categorias[$nomeCategoria];
            $descricao = Arr::random(self::DESCRICOES[$nomeCategoria]);

            // A prioridade vem do mesmo classificador que a tela usa; em 15% dos casos a atendente "corrige" para outra.
            $prioridade = $classificador->classificar($descricao)->prioridade;
            if (random_int(1, 100) <= 15) {
                $prioridade = Arr::random(PrioridadeChamado::cases());
            }

            $horasSla = $sla->horas($categoria, $prioridade);
            $vencendoAgora = $i < self::VENCENDO_AGORA;

            if ($vencendoAgora) {
                // Aberto de modo que o prazo caia entre 1 h e (no máximo) 22 h a partir de agora.
                $faltam = random_int(1, max(1, min(22, $horasSla - 1)));
                $abertoEm = now()->subHours($horasSla - $faltam);
                $status = $i % 2 === 0 ? StatusChamado::Aberto : StatusChamado::EmAtendimento;
            } else {
                $abertoEm = $this->dataAleatoria();
                $status = $this->sortearStatus($abertoEm);
            }

            $prazo = $sla->prazo($abertoEm, $categoria, $prioridade);

            $concluidoEm = null;
            if ($status === StatusChamado::Concluido) {
                // Levou de 30% a 140% do prazo: alguns concluem com atraso. Nunca no futuro.
                $concluidoEm = $abertoEm->copy()->addMinutes((int) ($horasSla * 60 * random_int(30, 140) / 100));
                if ($concluidoEm->isFuture()) {
                    $concluidoEm = $abertoEm->copy()->addSeconds((int) ($abertoEm->diffInSeconds(now()) * 0.8));
                }
            }

            $equipe = match (true) {
                $status === StatusChamado::Aberto => random_int(1, 100) <= 55 ? null : $equipes->random(),
                default => $equipes->random(),
            };

            $chamado = Chamado::create([
                'unidade_id' => Arr::random($unidades),
                'categoria_id' => $categoria->id,
                'prioridade' => $prioridade,
                'status' => $status,
                'descricao' => $descricao,
                'aberto_em' => $abertoEm,
                'prazo_sla_em' => $prazo,
                'concluido_em' => $concluidoEm,
                'equipe_id' => $equipe?->id,
            ]);

            $tecnico = $equipe ? $tecnicosPorEquipe[$equipe->id] : null;
            $this->criarHistorico($chamado, $atendente, $gestor, $tecnico, $equipe);
            $this->criarVistoria($chamado, $equipe);
        }
    }

    private function sortearCategoria(): string
    {
        $sorteio = random_int(1, array_sum(self::PESOS));
        foreach (self::PESOS as $nome => $peso) {
            $sorteio -= $peso;
            if ($sorteio <= 0) {
                return $nome;
            }
        }

        return array_key_first(self::PESOS);
    }

    /** Data/hora de abertura em horário comercial, entre agora e 8 semanas atrás. */
    private function dataAleatoria(): CarbonInterface
    {
        $data = now()->subDays(random_int(0, 55))->setTime(random_int(8, 17), random_int(0, 59));

        return $data->isFuture() ? $data->subDay() : $data;
    }

    /** Chamados recentes ainda estão abertos; os antigos tendem a estar concluídos. */
    private function sortearStatus(CarbonInterface $abertoEm): StatusChamado
    {
        $idadeEmHoras = $abertoEm->diffInHours(now());
        $sorteio = random_int(1, 100);

        if ($idadeEmHoras < 48) {
            return $sorteio <= 60 ? StatusChamado::Aberto : StatusChamado::EmAtendimento;
        }

        // De 2 a 7 dias: ainda há muita coisa em andamento. Acima disso, quase tudo já foi resolvido
        // (e os poucos que sobram em aberto são justamente os chamados vencidos que o painel destaca).
        if ($idadeEmHoras < 24 * 7) {
            return match (true) {
                $sorteio <= 40 => StatusChamado::Concluido,
                $sorteio <= 70 => StatusChamado::EmAtendimento,
                $sorteio <= 95 => StatusChamado::Aberto,
                default => StatusChamado::Cancelado,
            };
        }

        return match (true) {
            $sorteio <= 86 => StatusChamado::Concluido,
            $sorteio <= 93 => StatusChamado::Cancelado,
            $sorteio <= 97 => StatusChamado::EmAtendimento,
            default => StatusChamado::Aberto,
        };
    }

    private function criarHistorico(Chamado $chamado, User $atendente, User $gestor, ?User $tecnico, ?Equipe $equipe): void
    {
        $linhas = [[$atendente, 'abertura', 'Chamado aberto.', $chamado->aberto_em]];
        $momento = $chamado->aberto_em->copy();

        if ($equipe) {
            $momento = $momento->copy()->addMinutes(random_int(10, 180));
            $linhas[] = [$atendente, 'atribuicao', "Atribuído à {$equipe->nome}.", $momento->min(now())];
        }

        if ($chamado->status !== StatusChamado::Aberto) {
            $momento = $momento->copy()->addHours(random_int(1, 12));
            $linhas[] = [$tecnico ?? $gestor, 'mudanca_status', 'Aberto → Em atendimento', $momento->min(now())];
            $linhas[] = [$tecnico ?? $gestor, 'observacao', Arr::random([
                'Cliente contatado, visita combinada.',
                'Equipe esteve no local e fotografou o problema.',
                'Material solicitado ao almoxarifado.',
            ]), $momento->copy()->addHours(2)->min(now())];
        }

        if ($chamado->status === StatusChamado::Concluido) {
            $linhas[] = [$tecnico ?? $gestor, 'mudanca_status', 'Em atendimento → Concluído', $chamado->concluido_em];
        }

        if ($chamado->status === StatusChamado::Cancelado) {
            $linhas[] = [$gestor, 'mudanca_status', 'Em atendimento → Cancelado. Cliente informou que o problema se resolveu.', $momento->copy()->addHours(6)->min(now())];
        }

        foreach ($linhas as [$autor, $acao, $texto, $quando]) {
            HistoricoChamado::create([
                'chamado_id' => $chamado->id,
                'usuario_id' => $autor->id,
                'acao' => $acao,
                'observacao' => $texto,
                'criado_em' => $quando,
            ]);
        }
    }

    private function criarVistoria(Chamado $chamado, ?Equipe $equipe): void
    {
        $comVistoria = in_array($chamado->status, [StatusChamado::EmAtendimento, StatusChamado::Concluido], true);

        if (! $equipe || ! $comVistoria || random_int(1, 100) > 75) {
            return;
        }

        $dataHora = $chamado->aberto_em->copy()->addHours(random_int(6, 60))->setMinutes(0);
        $aconteceu = $dataHora->isPast();

        Vistoria::create([
            'chamado_id' => $chamado->id,
            'equipe_id' => $equipe->id,
            'data_hora' => $dataHora,
            'resultado' => $aconteceu
                ? Arr::random($chamado->status === StatusChamado::Concluido ? self::RESULTADOS_CONCLUIDO : self::RESULTADOS_ANDAMENTO)
                : null, // vistoria futura: ainda sem resultado
        ]);
    }
}
