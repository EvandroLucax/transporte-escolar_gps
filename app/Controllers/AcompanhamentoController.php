<?php
declare(strict_types=1);

/** Adapta os cadastros persistidos para o acompanhamento, sem gerar posições reais. */
final class AcompanhamentoController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function index(array $query): array
    {
        $rotas = (new Rota($this->db))->all();
        $rotaId = positive_id($query['rota'] ?? null);
        $ids = array_map(static fn(array $rota): int => (int) $rota['id'], $rotas);
        if (!in_array($rotaId, $ids, true)) {
            $rotaId = $ids[0] ?? 0;
        }

        $dados = [];
        foreach ($rotas as $rota) {
            if ((int) $rota['id'] !== $rotaId) {
                continue;
            }
            $dados[] = [
                'id' => $rotaId,
                'nome' => $rota['nome'],
                'regiao' => $rota['regiao'],
                'duracao' => (int) $rota['duracao_min'],
                'pontos' => (new Ponto($this->db))->forRoute($rotaId),
                'onibus' => (new Onibus($this->db))->forRoute($rotaId),
            ];
        }

        return [
            'view' => 'acompanhamento',
            'data' => ['rotas' => $rotas, 'rotaId' => $rotaId, 'dados' => $dados],
        ];
    }
}
