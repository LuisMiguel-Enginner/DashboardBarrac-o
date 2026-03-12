<?php
$hoje = date('Y-m-d');
$osList = [
  ['id'=>101,'veiculo'=>'Gol 1.6 ABC-1234','status'=>'Aguardando','prioridade'=>'Alta','previsto'=>$hoje,'valor'=>350,'problema_relato'=>'Falha de partida','problema_resolvido'=>null,'due'=>date('Y-m-d',strtotime('+1 day')),'responsavel'=>'Carlos'],
  ['id'=>102,'veiculo'=>'Onix 1.0 XYZ-5678','status'=>'Em Execução','prioridade'=>'Média','previsto'=>$hoje,'valor'=>780,'problema_relato'=>'Barulho suspensão','problema_resolvido'=>null,'due'=>date('Y-m-d'),'responsavel'=>'Ana'],
  ['id'=>103,'veiculo'=>'Hilux DEF-4321','status'=>'Teste de Rua','prioridade'=>'Baixa','previsto'=>$hoje,'valor'=>1200,'problema_relato'=>'Luz injeção','problema_resolvido'=>'Sensor trocado','due'=>date('Y-m-d',strtotime('+2 day')),'responsavel'=>'João'],
  ['id'=>104,'veiculo'=>'Civic GHI-8765','status'=>'Finalizado','prioridade'=>'Alta','previsto'=>$hoje,'valor'=>950,'problema_relato'=>'Trepidação freio','problema_resolvido'=>'Pastilhas e discos','due'=>date('Y-m-d',strtotime('-1 day')),'responsavel'=>'Carlos'],
];
$mechanics = [
  ['id'=>1,'nome'=>'Carlos','foto'=>null,'especialidade'=>'Injeção Eletrônica','tipo_servico'=>'Diagnóstico','ocupacao'=>80,'produtividade'=>18],
  ['id'=>2,'nome'=>'Ana','foto'=>null,'especialidade'=>'Suspensão','tipo_servico'=>'Correções','ocupacao'=>60,'produtividade'=>22],
  ['id'=>3,'nome'=>'João','foto'=>null,'especialidade'=>'Elétrica','tipo_servico'=>'Instalações','ocupacao'=>70,'produtividade'=>15],
];
$mechStats = [];
foreach ($mechanics as $m) {
  $demands = $m['produtividade'];
  $concluidos = max(0, (int)floor($demands*0.8));
  $tempoMedio = round(($m['ocupacao']/100)*3.2,1);
  $restantes = max(0, $demands - $concluidos);
  $andamento = (int)round($restantes*0.5);
  $pendentes = max(0, $restantes - $andamento);
  $mechStats[] = [
    'id'=>$m['id'],
    'nome'=>$m['nome'],
    'demands'=>$demands,
    'concluidos'=>$concluidos,
    'finalizadas_mes'=>$concluidos,
    'andamento'=>$andamento,
    'pendentes'=>$pendentes,
    'especialidade'=>$m['especialidade'],
    'tipo_servico'=>$m['tipo_servico'],
    'tempo_medio'=>$tempoMedio,
  ];
}
$scheduleSlots = [
  ['dia'=>$hoje,'hora'=>'09:00','cliente'=>'Marcos','confirmado'=>true,'servico'=>'Troca óleo','prioridade'=>'Baixa'],
  ['dia'=>$hoje,'hora'=>'10:00','cliente'=>'Lucia','confirmado'=>false,'servico'=>'Alinhamento','prioridade'=>'Média'],
  ['dia'=>$hoje,'hora'=>'14:00','cliente'=>'Pedro','confirmado'=>true,'servico'=>'Diagnóstico injeção','prioridade'=>'Alta'],
];
$kpiServices = [
  ['servico'=>'Troca de óleo','qtd'=>42],
  ['servico'=>'Alinhamento','qtd'=>28],
  ['servico'=>'Diagnóstico injeção','qtd'=>17],
];
$kpiRevenue = [
  ['tipo'=>'Elétrica','valor'=>12400],
  ['tipo'=>'Suspensão','valor'=>9800],
  ['tipo'=>'Injeção','valor'=>15350],
];
$kpiVehicles = [
  ['veiculo'=>'Onix','freq'=>12],
  ['veiculo'=>'Gol','freq'=>10],
  ['veiculo'=>'Hilux','freq'=>7],
];
