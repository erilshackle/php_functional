# php-functional — Mini Framework PHP funcional

## Visão Geral

`php-functional` é um micro-framework PHP focado em simplicidade e funcionalidade.

Ele não usa redirecionamentos para uma única `index.php` — a pasta `public/` serve arquivos e páginas diretamente.

A ideia central é organizar suas páginas com um layout reutilizável e uma arquitetura leve, facilitando inclusão de funções e autoload automático.

---

## Estrutura básica

```
/
├── core.php          # Arquivo principal que carrega o bootstrap do framework
├── core/
│   └── autoload.php  # Autoload e bootstrap interno
├── public/
│   ├── pagina1.php   # Páginas servidas diretamente pelo servidor
│   ├── pagina2.php
│   └── @layout.php   # Layout comum, incluído nas páginas
├── functions/        # Funções auxiliares e helpers
├── vendor/           # Composer e bibliotecas externas (se usar)
```

---

## Fluxo de uso

### 1. Public — pasta das páginas

* O servidor web (Apache, Nginx) serve os arquivos diretamente da pasta `public/`.
* **Não existe redirecionamento** para `index.php` — cada página é acessada diretamente.
* Exemplo: `http://meusite.com/pagina1.php`

### 2. O arquivo `@layout.php`

* O arquivo `@layout.php` é responsável por estruturar as páginas.
* **Ele deve ser criado pelo desenvolvedor** e incluído em cada página para reutilizar código comum (header, footer, menus).
* Funciona como uma espécie de controller/middleware para cada página.

### 3. Inclusão do `core.php`

* O `@layout.php` **deve incluir** o arquivo `core.php` na raiz do projeto:

```php
require_once __DIR__ . '/../core.php';
```

* O `core.php` já está pronto e executa:

  * Inclusão do `core/autoload.php` para carregar funções e autoload de classes;
  * Inicialização automática da sessão (`session_start`);
  * Configurações do PHP (`php_ini`), caso necessário;
  * Inclusão do autoload do Composer, se existir.

### 4. Uso da função `layout()`

* Após incluir o `core.php`, o `@layout.php` deve chamar a função:

```php
layout(string $layout, string $title = '', string $baseUri = '');
```

* Essa função encapsula o conteúdo da página dentro do template/layout escolhido.
* É responsável por montar o HTML comum (header, footer, etc) e inserir a view da página.

---

## Exemplo simplificado do `@layout.php`

```php
<?php
// Inclui o core para carregar funções e iniciar sessão
require_once __DIR__ . '/../core.php';

// Define título e base URI (exemplo)
$title = 'Minha Página';
$baseUri = '/';

// Chama o layout passando o nome do template, título e baseUri
layout('main', $title, $baseUri);
```

---

## Como criar páginas

* Cada página na pasta `public/` pode conter um controller simples que prepare dados, e depois inclua o `@layout.php`.
* Exemplo: `public/pagina1.php`

```php
<?php
// Preparar dados para view, se necessário
$data = ['nome' => 'Eril TS'];

// Inclui o layout, que vai montar o HTML com os dados
require '@layout.php';
```

* O layout poderá acessar as variáveis preparadas na página.

---

## Benefícios

* Código organizado e reutilizável através do layout.
* Sem complexidade de rotas ou frameworks grandes.
* Autoload e funções úteis já carregados pelo core.
* Controle direto do que é servido pelo servidor web, simples para pequenos sites e APIs.

---

## Para começar

1. Crie sua pasta `public/` e as páginas PHP dentro dela.
2. Crie seu arquivo `@layout.php` incluindo `core.php` e chamando `layout()`.
3. Desenvolva os templates e organize funções em `functions/`.
4. Configure seu servidor para apontar para a pasta `public/`.

---