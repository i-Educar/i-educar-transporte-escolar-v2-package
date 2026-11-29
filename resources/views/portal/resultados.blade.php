@extends('transporte-escolar::portal.layout')

@section('titulo', 'Resultados do transporte escolar')

@section('portal')
    <h1>Resultados publicados</h1>
    <p class="lead">Lista pública das decisões recentes de transporte escolar, com nomes parcialmente ocultos.</p>

    @include('buriti-ui::setor-contato', [
        'setor' => $setor ?? null,
        'titulo' => 'Setor de transporte escolar',
    ])

    @include('buriti-ui::lista-resultados-publica', [
        'titulo' => 'Pedidos deferidos / conferidos',
        'lead' => 'Publicação institucional para consulta da comunidade.',
        'cabecalhos' => ['Protocolo', 'Aluno', 'Escola', 'Situação'],
        'linhas' => $linhas ?? [],
    ])

    <div class="acoes">
        <a class="botao claro" href="{{ url('/transporte-escolar/familia') }}">Início</a>
        <a class="botao claro" href="{{ url('/transporte-escolar/familia/protocolo') }}">Acompanhar protocolo</a>
    </div>
@endsection
