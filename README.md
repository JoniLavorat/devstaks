# DevTasks

Aplicação web para organizar tarefas e compromissos.

## Funcionalidades

- Criar, editar, excluir e favoritar tarefas
- Definir data, horário, local, pessoas, descrição e lembrete
- Consultar tarefas na agenda e no calendário mensal
- Ver os detalhes de cada tarefa
- Cadastrar locais e pessoas favoritas
- Receber lembretes enquanto a página estiver aberta

## Tecnologias

- PHP 8
- PDO
- SQLite
- HTML, CSS e JavaScript

## Estrutura

```text
devstaks/
├── index.php
├── agenda.php
├── calendario.php
├── detalhes.php
├── adicionar.php
├── editar.php
├── excluir.php
├── favoritos.php
├── locais.php
├── pessoas.php
├── config/
│   └── database.php
├── assets/
│   ├── css/
│   └── js/
└── README.md
```

## Como executar

Requisitos: PHP 8 ou superior com suporte a SQLite/PDO.

Na pasta do projeto, execute:

```bash
php -S 127.0.0.1:8080
```

Depois acesse:

```text
http://127.0.0.1:8080
```

O arquivo `devtasks.sqlite` é criado automaticamente em `config/database.php` quando o projeto inicia.

## Banco de dados

A aplicação usa SQLite. As tabelas necessárias são criadas automaticamente na primeira execução:

- `tarefas`
- `locais_favoritos`
- `pessoas_favoritas`

## Autor

[@jonelavorat](https://github.com/jonelavorat)
