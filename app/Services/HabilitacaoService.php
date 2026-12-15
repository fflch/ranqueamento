<?php

namespace App\Services;

use App\Models\Declinio;
use App\Models\Escolha;
use App\Models\User;
use App\Models\Score;
use App\Models\Ranqueamento;
use Illuminate\Database\Eloquent\Builder;

class HabilitacaoService
{
    public static function options(Ranqueamento $ranqueamento)
    {
        $declinios = Declinio::where('ranqueamento_id', $ranqueamento->id)->pluck('user_id');

        $escolhas = Escolha::select(['prioridade','hab_id', 'user_id'])
            ->with(['hab:id,nomhab,perhab'])
            ->where('ranqueamento_id', $ranqueamento->id)
            ->orderBy('user_id')
            ->orderBy('prioridade')
            ->get()
            ->groupBy('user_id'); // agrupa uma vez só, em vez de varrer todas as escolhas para cada aluno

        // carrega todos os scores do ranqueamento de uma vez, em vez de uma consulta por aluno
        $scores = Score::with('hab')
            ->where('ranqueamento_id', $ranqueamento->id)
            ->get()
            ->keyBy('codpes');

        $alunos = User::wherehas('escolhas', function (Builder $query) use ($ranqueamento) {
                $query->where('ranqueamento_id', $ranqueamento->id);
            })
            ->select(['id','codpes','name','email'])
            ->orderBy('name')
            ->get()
            ->map(function($aluno) use($declinios, $escolhas, $scores, $ranqueamento) {

                $score = $scores->get($aluno->codpes);
                $aluno = [
                    'id' => $aluno->id,
                    'codpes' => $aluno->codpes,
                    'name' => $aluno->name,
                    'email' => $aluno->email,
                    'media' => 0,
                    'classificacao' => '',
                    'prioridade_classificacao' => '',
                    'posicao' => '',
                    'declinou' => $declinios->contains($aluno->id) ? 'sim' : 'não',
                ];


                if($score) {
                    $aluno['media'] = $score->nota;
                    $aluno['classificacao'] = $score->hab ? $score->hab->nomhab: $score->hab;
                    $aluno['prioridade_classificacao'] = $score->prioridade_eleita;
                    $aluno['posicao'] = $score->posicao;
                }

                $habilitacoes = $escolhas->get($aluno['id'], collect())->keyBy('prioridade');

                for ($prioridade = 1; $prioridade <= $ranqueamento->max; $prioridade++) {
                    $habilitacao = $habilitacoes->get($prioridade);
                    if($habilitacao) {
                        $aluno['nomhab' . $prioridade] = $habilitacao->hab->nomhab . ' - ' . $habilitacao->hab->perhab;
                    } else {
                        $aluno['nomhab' . $prioridade] = '-';
                    }
                }

                return $aluno;

            });

        return $alunos;
    }

    public static function headings(Ranqueamento $ranqueamento) {

        $heading = ['id','Número USP','Nome','E-mail','Média','Classificação','Prioridade Eleita','Posição','Declinou do Português?'];

        for ($prioridade = 1; $prioridade <= $ranqueamento->max; $prioridade++) {
            $heading[] = 'Opção ' . $prioridade; 
        }

        return $heading;
    }
}
