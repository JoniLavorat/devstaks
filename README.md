# ✨ DevTasks

Uma agenda digital simples e colorida para organizar tarefas, compromissos e lembretes. Feita com PHP e SQLite, sem dependências externas para instalar.

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8 ou superior">
  <img src="https://img.shields.io/badge/SQLite-banco%20local-7259E8?style=for-the-badge&logo=sqlite&logoColor=white" alt="SQLite">
  <img src="https://img.shields.io/badge/HTML-CSS-JavaScript-43B9C9?style=for-the-badge&logo=html5&logoColor=white" alt="HTML, CSS e JavaScript">
</p>

## 🚀 O que você pode fazer

- Criar, editar, excluir e favoritar tarefas.
- Adicionar data, horário, local, pessoas, descrição e lembretes aos compromissos.
- Visualizar compromissos em uma agenda ou calendário mensal.
- Consultar detalhes e receber avisos de compromissos próximos.
- Cadastrar locais e pessoas favoritos para reutilizá-los.
- Ativar ou desativar o som dos lembretes.
- Usar a interface em tema claro ou escuro, conforme a preferência do dispositivo.
- Ver os tons de destaque e as ondas do fundo mudarem suavemente entre várias cores.
- Acessar uma demonstração estática no GitHub Pages, com tarefas guardadas no navegador.

## 🧰 Tecnologias

- PHP 8 ou superior
- PDO com SQLite
- HTML, CSS e JavaScript

## 📦 Executar localmente

### Requisitos

- PHP 8 ou superior
- Extensões PHP `PDO` e `pdo_sqlite`

### Iniciar

Clone o repositório, entre na pasta do projeto e inicie o servidor PHP integrado:

```bash
git clone https://github.com/JoniLavorat/devstaks.git
cd devstaks
php -S 127.0.0.1:8080
```

Abra [http://127.0.0.1:8080](http://127.0.0.1:8080) no navegador.

O SQLite cria o arquivo `devtasks.sqlite` na pasta principal na primeira execução. As tabelas e colunas necessárias são preparadas automaticamente.

## 🌐 Demonstração no GitHub Pages

O GitHub Pages publica a versão estática que fica em `docs/`. Ela permite criar, editar, concluir, favoritar e excluir tarefas, mas guarda esses dados no armazenamento local do navegador. Os dados não são sincronizados entre dispositivos nem ligados ao SQLite da versão PHP.

Nas configurações do repositório, selecione **GitHub Actions** como fonte de publicação do Pages. O workflow `.github/workflows/pages.yml` publica automaticamente a pasta `docs/` a cada alteração nessa pasta.

## 🗂️ Estrutura

```text
devstaks/
├── index.php             # Página inicial e lista de tarefas
├── adicionar.php         # Cadastro de tarefas e compromissos
├── agenda.php            # Visualização em agenda
├── calendario.php        # Calendário mensal
├── detalhes.php          # Detalhes do compromisso
├── editar.php            # Edição de tarefas
├── excluir.php           # Exclusão de tarefas
├── favoritos.php         # Tarefas favoritas
├── locais.php            # Locais favoritos
├── pessoas.php           # Pessoas favoritas
├── config/
│   └── database.php      # Conexão e preparação do SQLite
└── assets/
    ├── css/style.css
    └── js/menu.js
```

## 👋 Autor

Desenvolvido por [Joni Lavorat](https://github.com/JoniLavorat).
