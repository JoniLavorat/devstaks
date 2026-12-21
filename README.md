<div align="center">

# 🚀 Agenda Rocket

### Sua agenda digital inteligente.

Organize tarefas, compromissos e lembretes em uma única aplicação web.

<p>
  <a href="https://github.com/JoniLavorat/devstaks">
    <img src="https://img.shields.io/badge/GitHub-Reposit%C3%B3rio-181717?style=for-the-badge&logo=github&logoColor=white" alt="Repositório no GitHub">
  </a>
  <img src="https://img.shields.io/badge/PHP-8%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8 ou superior">
  <img src="https://img.shields.io/badge/SQLite-Banco%20de%20dados-003B57?style=for-the-badge&logo=sqlite&logoColor=white" alt="SQLite">
  <img src="https://img.shields.io/badge/JavaScript-Interatividade-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black" alt="JavaScript">
</p>

<p>
  <img src="https://img.shields.io/badge/HTML5-E34F26?style=flat-square&logo=html5&logoColor=white" alt="HTML5">
  <img src="https://img.shields.io/badge/CSS3-1572B6?style=flat-square&logo=css3&logoColor=white" alt="CSS3">
  <img src="https://img.shields.io/badge/PDO-Acesso%20a%20dados-6C7A89?style=flat-square" alt="PDO">
  <img src="https://img.shields.io/badge/Status-Em%20desenvolvimento-2EA44F?style=flat-square" alt="Em desenvolvimento">
</p>

</div>

---

## 📌 Sobre o projeto

**Agenda Rocket** é uma aplicação web desenvolvida para facilitar a organização da rotina. O sistema reúne tarefas, compromissos, calendário, pessoas e locais favoritos em uma interface única.

O projeto foi criado como uma experiência prática de desenvolvimento web, com foco na integração entre **back-end, banco de dados e interface do usuário**.

## ✨ Funcionalidades

| Recurso | Descrição |
| --- | --- |
| ✅ **Gerenciamento de tarefas** | Criar, consultar, editar, excluir e favoritar tarefas. |
| 📅 **Relógio e calendário sob demanda** | Acompanhar a hora e data; abrir o calendário ao clicar e selecionar um dia para filtrar tarefas. |
| 🗂️ **Cadastro em drawer** | Abrir o formulário de nova tarefa em um painel lateral à esquerda. |
| 📒 **Agenda** | Consultar compromissos organizados por data e horário. |
| 🔔 **Lembretes com som** | Definir a antecedência por tarefa e ativar ou silenciar o sino ao lado do relógio; os avisos tocam no horário escolhido e na hora do compromisso enquanto a página está aberta. |
| 👥 **Pessoas favoritas** | Cadastrar, editar, excluir e reutilizar pessoas nos compromissos. |
| 📍 **Locais favoritos** | Manter locais cadastrados para selecionar ao criar um compromisso. |
| 📝 **Detalhes do compromisso** | Registrar informações adicionais sobre cada atividade. |
| 🪟 **Drawer de cadastro** | Abrir o formulário em um painel lateral, sem sair da tela principal. |
| 🎨 **Interface adaptável** | Tema claro ou escuro conforme a preferência do dispositivo, com elementos visuais animados. |
| 💬 **Mensagens de feedback** | Exibir avisos visuais para ações realizadas no sistema. |
| 🌐 **Demonstração no GitHub Pages** | Versão estática com tarefas guardadas localmente no navegador, sem conexão com PHP ou SQLite; inclui links sociais no rodapé. |

> **Observação sobre os lembretes:** os horários são verificados enquanto a página está aberta. Ative o sino pelo ícone junto ao relógio para ouvir os avisos; notificações do sistema dependem da permissão concedida pelo navegador.

## 🛠️ Tecnologias

<div align="center">

| Tecnologia | Utilização |
| :---: | --- |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/php/php-original.svg" width="34" alt="PHP"> **PHP 8+** | Regras de negócio e processamento no servidor |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/sqlite/sqlite-original.svg" width="34" alt="SQLite"> **SQLite** | Persistência dos dados |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/html5/html5-original.svg" width="34" alt="HTML5"> **HTML5** | Estrutura das páginas |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/css3/css3-original.svg" width="34" alt="CSS3"> **CSS3** | Layout, responsividade e animações |
| <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/javascript/javascript-original.svg" width="34" alt="JavaScript"> **JavaScript** | Interações e comportamento da interface |
| **PDO** | Conexão com o banco e consultas preparadas |

</div>

## ⚙️ Como executar localmente

### Pré-requisitos

- PHP 8.0 ou superior.
- Extensões PHP **PDO** e **pdo_sqlite** habilitadas.
- Git para clonar o repositório (ou baixe o projeto em ZIP).

### 1. Clone o repositório

```bash
git clone https://github.com/JoniLavorat/devstaks.git
```

### 2. Entre na pasta do projeto

```bash
cd devstaks
```

### 3. Inicie o servidor PHP

```bash
php -S 127.0.0.1:8000
```

### 4. Acesse no navegador

Abra:

[​http://127.0.0.1:8000](http://127.0.0.1:8000)

### Banco de dados

O projeto utiliza SQLite. Na primeira execução, a conexão definida em `config/database.php` prepara automaticamente as tabelas e colunas necessárias. O arquivo `devtasks.sqlite` é criado na pasta principal do projeto.

## 🌐 Demonstração no GitHub Pages

A versão estática publicada pelo GitHub Pages permite criar, editar, concluir, favoritar e excluir tarefas. Ela guarda os dados somente no armazenamento local do navegador; não há sincronização entre dispositivos nem conexão com o SQLite da versão PHP.

A página também apresenta o **Rocky**, assistente planejado para a Agenda Rocket. No GitHub Pages ele aparece como prévia visual; a conversa com inteligência artificial depende da aplicação PHP local integrada ao Ollama e não é executada pelo Pages.

**Acesse a demonstração:** [jonilavorat.github.io/devstaks](https://jonilavorat.github.io/devstaks/)

Selecione **GitHub Actions** como fonte de publicação do Pages nas configurações do repositório. O workflow `.github/workflows/pages.yml` publica automaticamente o conteúdo de `docs/` quando essa pasta é alterada.

## 🗂️ Estrutura do projeto

```text
devstaks/
├── .github/
│   └── workflows/
│       └── pages.yml
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── menu.js
├── config/
│   └── database.php
├── index.php
├── adicionar.php
├── agenda.php
├── calendario.php
├── detalhes.php
├── editar.php
├── excluir.php
├── favoritos.php
├── locais.php
├── pessoas.php
├── docs/                 # Demonstração estática publicada no GitHub Pages
└── README.md
```

## 🗄️ Banco de dados

As principais tabelas utilizadas pela aplicação são:

- `tarefas` — guarda tarefas, datas, horários, lembretes e informações dos compromissos.
- `pessoas_favoritas` — armazena as pessoas cadastradas.
- `locais_favoritos` — armazena os locais cadastrados.

O acesso aos dados é feito com **PDO** e consultas preparadas.

## 🎯 Objetivos de aprendizado

O desenvolvimento da Agenda Rocket permite praticar:

- Construção de aplicações web com PHP.
- Operações CRUD e integração com SQL.
- Modelagem e persistência de dados com SQLite.
- Separação entre estrutura, apresentação e comportamento.
- Manipulação do DOM e eventos com JavaScript.
- Criação de interfaces responsivas e interativas.
- Investigação de erros, testes manuais e evolução incremental de funcionalidades.

## 👨‍💻 Autor

Desenvolvido por **[Joni Lavorat](https://github.com/JoniLavorat)**.

- 💻 GitHub: [@JoniLavorat](https://github.com/JoniLavorat)
- 🚀 Projeto: [Agenda Rocket — repositório](https://github.com/JoniLavorat/devstaks)

---

<div align="center">

**Agenda Rocket 🚀**

*Sua agenda digital inteligente.*

Feito com dedicação, código e aprendizado contínuo. 💚

</div>
