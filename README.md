# EasyMed — Cadastro de Pacientes

Sistema de cadastro de pacientes de uma clínica, com **frontend e backend separados**, construído com foco nos **princípios SOLID**. Trabalho da disciplina de Desenvolvimento de Sistemas Web (UNIALFA), evoluído a partir do CRUD didático de Pessoas proposto pelo professor.

Sem frameworks: apenas **Apache, PHP, JavaScript, HTML, CSS e Docker** (mais o MySQL como banco).

## Sumário

1. [Visão geral](#1-visão-geral)
2. [O que mudou em relação ao projeto base](#2-o-que-mudou-em-relação-ao-projeto-base)
3. [Problemas do projeto base que foram resolvidos](#3-problemas-do-projeto-base-que-foram-resolvidos)
4. [Como executar](#4-como-executar)
5. [Como usar o sistema](#5-como-usar-o-sistema)
6. [Campos e regras de validação](#6-campos-e-regras-de-validação)
7. [API](#7-api)
8. [Princípios SOLID no projeto](#8-princípios-solid-no-projeto)
9. [Estrutura do projeto](#9-estrutura-do-projeto)
10. [Testes](#10-testes)
11. [Limitações e pendências conhecidas](#11-limitações-e-pendências-conhecidas)

---

## 1. Visão geral

| Camada | Tecnologia | Endereço |
|---|---|---|
| Frontend | Apache httpd 2.4 + HTML/CSS/JS (ES Modules) | http://localhost:8080 |
| Backend (API) | Apache + PHP 8.3 | http://localhost:8081 |
| Banco | MySQL 8.4 (volume Docker `mysql-data`) | interno |

Os containers são independentes: o frontend não executa PHP e a API não devolve HTML. O único contrato entre eles é a API JSON descrita na seção 7.

Fluxo no backend: `Router → Controller → Service → Repository → PDO → MySQL`.

---

## 2. O que mudou em relação ao projeto base

| Área | Projeto base | EasyMed |
|---|---|---|
| Tema | CRUD de `Pessoa` | CRUD de `Paciente` de uma clínica (rota `/pacientes`) |
| Campos | nome, cpf, rg, nome da genitora | + data de nascimento, telefone, e-mail (opcional) e convênio (opcional) |
| Banco | SQLite em arquivo | **MySQL 8.4** com healthcheck; o backend só sobe depois que o banco está saudável |
| Validação (backend) | Um único validador com todos os campos escritos no código | **Uma classe de regra por campo** (`Domain/Regra`), registradas em `RegrasPaciente` |
| Validação (frontend) | Funções fixas dentro de `validador.js` | **Lista de regras** `REGRAS_PACIENTE`, injetável em `validarPaciente(dados, regras)` |
| Máscaras | Apenas CPF | CPF e **telefone**, com a mesma função genérica `aplicarMascara(entrada, formatar)` e preservação do cursor |
| Formulário | Quatro campos | Oito campos; leitura e preenchimento derivados do mapa de campos |
| Tabela | Nome, CPF, RG, genitora | Nome, CPF, nascimento, telefone, convênio (RG, genitora e e-mail aparecem ao editar) |
| Visual | Tema azul genérico | Identidade **EasyMed**: paleta verde-água, tabela zebrada com destaque ao passar o mouse, estados de erro, sucesso e informação |
| Testes | 109 + 54 + 56 casos | **121 + 58 + 91 casos**, cobrindo os campos novos, as máscaras e os formatadores |
| Teste de fumaça | Payload de 4 campos | Payload completo com os 8 campos |

---
<img width="1907" height="906" alt="image" src="https://github.com/user-attachments/assets/55c2e5ac-5f0a-489c-bf26-8203111339ec" />


## 3. Problemas do projeto base que foram resolvidos

Não encontramos bugs funcionais no projeto base: o CRUD original funciona e é bem testado. Os pontos abaixo são **limitações de design e de infraestrutura** que atrapalhavam a evolução do sistema, mais algumas **armadilhas que apareceram na troca de banco** e foram tratadas.

| # | Problema | Como estava | Como ficou | Princípio |
|---|---|---|---|---|
| 1 | **Validador fechado para extensão** | `PacienteValidator` conhecia cada campo; um campo novo obrigava a editar a classe (normalização, validação e lista de erros) | O validador só percorre uma lista de `RegraCampo`. Campo novo = classe de regra nova + uma linha em `RegrasPaciente` | OCP, SRP |
| 2 | **Validação do navegador monolítica** | Funções `validarNome`, `validarCpf`, `validarRg` fixas e um objeto com os campos escrito à mão | `REGRAS_PACIENTE` (lista) e `validarPaciente(dados, regras = REGRAS_PACIENTE)`: as regras podem ser trocadas, inclusive nos testes | OCP, DIP |
| 3 | **Máscara presa ao CPF** | `aplicarMascaraDeCpf` misturava a lógica do cursor com o formato do CPF | `aplicarMascara(entrada, formatar)` recebe a função de formatação; CPF e telefone reaproveitam a mesma lógica de cursor | OCP, DIP |
| 4 | **Formulário com campos repetidos no código** | Leitura e preenchimento listavam cada campo manualmente em vários pontos | `obterDadosFormulario` e `iniciarEdicao` percorrem o mapa `campos()`; um campo novo entra em um único lugar | OCP |
| 5 | **Repositório e infraestrutura acoplados ao SQLite** | SQL com `COLLATE NOCASE` e `strftime` no `UPDATE`; entrypoint criando e ajustando permissão do arquivo `.sqlite` | `MysqlPacienteRepository` com SQL próprio; `atualizado_em` mantido pelo banco (`ON UPDATE CURRENT_TIMESTAMP`); entrypoint só roda `init-db.php`; `depends_on` com healthcheck | LSP, DIP |
| 6 | **Falso "não encontrado" no MySQL** (armadilha da migração) | No MySQL, `rowCount()` de um `UPDATE` sem alteração de valores devolve 0, o que viraria 404 ao salvar uma edição idêntica | `PDO::MYSQL_ATTR_FOUND_ROWS` ligado em `Connection::createMysql`: o contrato "atualizar de id existente devolve true" continua valendo | LSP |
| 7 | **Configuração limitada ao caminho do banco** | `Config` só conhecia `DB_PATH` | `Config` expõe host, porta, banco, usuário e senha lidos de variáveis de ambiente | SRP |
| 8 | **Regra de data dependente do relógio** | (não existia) | `RegraDataNascimento` aceita um relógio injetável (`$hoje`), o que permite testar "data futura" sem depender do dia da execução | DIP |
| 9 | **Cobertura de teste restrita a 4 campos** | Testes montavam pessoas com 4 campos | Testes atualizados e ampliados: 12 casos novos de validação no backend, 4 novos casos HTTP, 23 casos novos no frontend (validação, formatadores e máscara de telefone) | LSP (contrato) |

---

## 4. Como executar

**Pré-requisitos:** Docker e Docker Compose.

```bash
# na raiz do projeto
docker compose up --build
```

Aguarde o MySQL e o backend ficarem `healthy` (na primeira subida o MySQL leva alguns segundos) e acesse **http://localhost:8080**.

```bash
docker compose down        # para os containers e mantém o banco
docker compose down -v     # para e apaga também o banco

docker compose logs -f backend
docker compose logs -f mysql
```

### Solução de problemas

| Sintoma | Causa provável / solução |
|---|---|
| "Rota não encontrada" ou tela antiga | Frontend em cache: `docker compose up --build -d frontend` e `Ctrl+Shift+R` no navegador |
| Tabela vazia e mensagens sumiram | Erro de JavaScript: abra `F12` → Console e leia a mensagem |
| Erro de coluna inexistente após mudar o esquema | `CREATE TABLE IF NOT EXISTS` não altera tabelas existentes: `docker compose down -v && docker compose up --build` |
| Porta 8080/8081 em uso | Altere o mapeamento em `docker-compose.yml` e `frontend/public/js/config.js` |
| Erro de CORS no console | Origem fora de `CORS_ALLOWED_ORIGINS` no `docker-compose.yml` |
| `favicon.ico 404` no console | Inofensivo: o navegador procura o ícone da aba |

---

## 5. Como usar o sistema

1. **Cadastrar:** preencha o formulário "Novo paciente" e clique em **Cadastrar**. Os campos de **e-mail** e **convênio** são opcionais; os demais são obrigatórios.
2. **Máscaras automáticas:** o CPF vira `000.000.000-00` e o telefone vira `(62) 99999-9999` enquanto você digita. Corrigir um dígito no meio do número não joga o cursor para o fim.
3. **Validação em dois níveis:** o navegador aponta o erro no próprio campo antes de enviar; se algo escapar, a API responde 422 e a mensagem aparece sob o campo correto.
4. **CPF duplicado:** não é possível cadastrar dois pacientes com o mesmo CPF; a mensagem aparece no campo CPF.
5. **Listagem:** a tabela mostra nome, CPF, nascimento, telefone e convênio, com contador de pacientes cadastrados.
6. **Editar:** clique em **Editar** na linha. O formulário volta preenchido com os oito campos e entra em modo de edição (botão "Salvar alterações"). **Cancelar edição** descarta as mudanças.
7. **Excluir:** clique em **Excluir** e confirme na janela.
8. **Clique duplo seguro:** o botão é desabilitado durante o envio, então um clique duplo gera um único cadastro.

**CPFs válidos para teste** (fictícios): `529.982.247-25`, `111.444.777-35`, `649.271.830-50`. Geradores de CPF encontrados na internet às vezes erram os dois dígitos finais; nesse caso o sistema recusa corretamente com "O CPF informado é inválido."

---

## 6. Campos e regras de validação

| Campo | Obrigatório | Regra |
|---|---|---|
| nome | sim | 3–120 caracteres, letras/espaços/apóstrofo/ponto/hífen; espaços repetidos são colapsados |
| cpf | sim | 11 dígitos, dígitos verificadores válidos, único; gravado só com dígitos |
| rg | sim | 4–20 caracteres (letras, números, `.`, `/`, `-`, espaço) |
| nome_genitora | sim | mesmas regras do nome |
| data_nascimento | sim | `AAAA-MM-DD`, data real (rejeita 30/02), não futura, ano ≥ 1900 |
| telefone | sim | 10 ou 11 dígitos com DDD (≥ 11); celular (11 dígitos) começa com 9; gravado só com dígitos |
| email | não | formato válido, até 120 caracteres; gravado em minúsculas |
| convenio | não | até 60 caracteres (letras, números, espaço e `.&'-`) |

A validação existe nos dois lados, de propósito: no navegador (`js/validador.js`) para resposta rápida, e na API (`Domain/Regra`), que é a **fonte da verdade**. Nunca confie apenas na validação do frontend.

---

## 7. API

Base: `http://localhost:8081`

| Método | Rota | Descrição | Sucesso |
|---|---|---|---|
| GET | `/health` | Verificação de saúde | 200 |
| GET | `/pacientes` | Lista pacientes | 200 |
| GET | `/pacientes/{id}` | Busca um paciente | 200 |
| POST | `/pacientes` | Cadastra paciente | 201 (+ `Location`) |
| PUT | `/pacientes/{id}` | Atualiza paciente | 200 |
| DELETE | `/pacientes/{id}` | Remove paciente | 204 |

Corpo de entrada (POST/PUT):

```json
{
  "nome": "Maria da Silva",
  "cpf": "529.982.247-25",
  "rg": "12.345.678-9",
  "nome_genitora": "Ana da Silva",
  "data_nascimento": "1990-05-20",
  "telefone": "(62) 99999-1234",
  "email": "Maria@Email.com",
  "convenio": "Unimed"
}
```

Resposta de sucesso (CPF, telefone e e-mail normalizados):

```json
{
  "data": {
    "id": 1,
    "nome": "Maria da Silva",
    "cpf": "52998224725",
    "rg": "12.345.678-9",
    "nome_genitora": "Ana da Silva",
    "data_nascimento": "1990-05-20",
    "telefone": "62999991234",
    "email": "maria@email.com",
    "convenio": "Unimed"
  }
}
```

Resposta de erro:

```json
{
  "error": {
    "code": "validation_error",
    "message": "Existem campos inválidos na requisição.",
    "fields": {
      "data_nascimento": "A data de nascimento não pode ser futura.",
      "telefone": "O telefone deve ter 10 ou 11 dígitos, com DDD."
    }
  }
}
```

| Status | Quando acontece |
|---|---|
| 400 | JSON malformado |
| 404 | Rota ou paciente inexistente |
| 405 | Método não permitido (responde `Allow`) |
| 409 | CPF recusado pela restrição UNIQUE do banco (corrida) |
| 415 | Corpo sem `Content-Type: application/json` |
| 422 | Validação de campos (inclusive CPF duplicado) |
| 500 | Erro inesperado (detalhes só no log do container) |

Exemplo com curl:

```bash
curl -X POST http://localhost:8081/pacientes \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria da Silva","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva","data_nascimento":"1990-05-20","telefone":"(62) 99999-1234","email":"maria@email.com","convenio":"Unimed"}'
```

---

## 8. Princípios SOLID no projeto

### 8.1 Visão geral: onde cada princípio aparece

| Princípio | Onde aparece |
|---|---|
| **S** — Responsabilidade Única | `Controller` (HTTP ↔ serviço), `Service` (regras de negócio), `Repository` (persistência), `ErrorHandler` (exceções → JSON), `PacientePresenter` (entidade → contrato JSON), `Config` (variáveis de ambiente), uma classe de regra por campo; no frontend, `ui/formulario.js`, `ui/tabela.js`, `ui/mensagens.js`, `telefone.js`, `data.js`, `cpf.js` |
| **O** — Aberto/Fechado | `PacienteValidator` e `validarPaciente` não mudam quando surge um campo novo; basta registrar uma regra. `aplicarMascara` aceita qualquer formatador. `Router::map()` aceita qualquer verbo |
| **L** — Substituição de Liskov | `PacienteRepository` tem três implementações intercambiáveis: `MysqlPacienteRepository` (produção), `PdoPacienteRepository` (SQLite, nos testes) e o dublê em memória. As duas últimas passam pelo mesmo contrato de testes. Qualquer `RegraCampo` pode substituir outra no validador |
| **I** — Segregação de Interfaces | `PacienteValidatorInterface` expõe só `validar()`; `RegraCampo` expõe só `campo()`, `normalizar()` e `validar()`; `PacienteRepository` expõe apenas as operações que o serviço usa |
| **D** — Inversão de Dependência | `PacienteService` depende de `PacienteRepository` e `PacienteValidatorInterface`; `PacienteValidator` depende de `RegraCampo`; o `Bootstrap` é o composition root e o único lugar que instancia classes concretas. No frontend, `criarPacientesApi({ baseUrl, fetchImpl })` recebe o `fetch` por parâmetro e `validarPaciente` recebe as regras |

### 8.2 Melhorias feitas neste trabalho e os princípios que cada uma atende

| Melhoria | Arquivos principais | Princípios | Por quê |
|---|---|---|---|
| Regras de validação por campo | `Domain/Regra/RegraCampo.php`, `RegraNome`, `RegraCpf`, `RegraRg`, `RegraDataNascimento`, `RegraTelefone`, `RegraEmail`, `RegraConvenio` | **SRP**, **ISP** | Cada classe valida e normaliza um único campo; a interface tem só três métodos, todos usados |
| Validador que percorre a lista de regras | `Domain/PacienteValidator.php` | **OCP**, **DIP** | Aceita campos novos sem edição; depende da abstração `RegraCampo` e recebe as regras no construtor |
| Ponto único de registro das regras | `Domain/Regra/RegrasPaciente.php` | **OCP**, **SRP** | A lista de regras do cadastro vive em um lugar só; o `Bootstrap` a injeta no validador |
| Troca de banco para MySQL | `Repository/MysqlPacienteRepository.php`, `Database/Connection.php`, `Bootstrap.php` | **LSP**, **DIP**, **OCP** | Nova implementação da mesma interface; `Service`, `Controller` e regras de negócio não foram alterados (a troca no `Bootstrap` foi de uma linha) |
| Dublê em memória e contrato compartilhado | `tests/repositorioEmMemoria.php`, `tests/contrato.php` | **LSP** | As mesmas promessas rodam em duas implementações, tornando "respeita a interface" algo verificado |
| Configuração do banco por ambiente | `Config/Config.php`, `docker-compose.yml` | **SRP**, **DIP** | O código depende de variáveis de ambiente, não de valores fixos; credenciais não ficam no PHP |
| Regra de data com relógio injetável | `Domain/Regra/RegraDataNascimento.php` | **DIP** | A dependência do "hoje" entra por parâmetro, o que facilita o teste |
| Regras de validação no navegador como lista | `frontend/public/js/validador.js` | **OCP**, **DIP**, **SRP** | Mesmo desenho do backend: regras por campo, injetáveis e isoladas |
| Máscara genérica com cursor preservado | `frontend/public/js/ui/formulario.js`, `telefone.js` | **OCP**, **DIP**, **SRP** | A função de formatação é passada como argumento; telefone foi adicionado sem alterar a lógica do cursor |
| Formulário guiado pelo mapa de campos | `frontend/public/js/ui/formulario.js` | **OCP** | Ler, preencher e limpar erros percorrem `campos()`; um campo novo entra em um só lugar |
| Formatadores puros | `frontend/public/js/telefone.js`, `data.js` | **SRP** | Cada arquivo tem uma função de formatação, sem acesso ao DOM, e é testável isoladamente |
| Tabela com colunas do tema | `frontend/public/js/ui/tabela.js` | **SRP** | A tabela só desenha linhas; formatação de CPF, data e telefone vem dos módulos próprios |

### 8.3 Exemplo prático de OCP: adicionar um campo à validação

Para validar, por exemplo, um campo `observacoes` (opcional, até 200 caracteres), **o validador não é editado**:

```php
// backend/src/Domain/Regra/RegraObservacoes.php
final class RegraObservacoes implements RegraCampo
{
    public function campo(): string { return 'observacoes'; }

    public function normalizar(string $valor): string { return $valor; }

    public function validar(string $valor): ?string
    {
        return mb_strlen($valor) > 200 ? 'As observações devem ter no máximo 200 caracteres.' : null;
    }
}
```

```php
// backend/src/Domain/Regra/RegrasPaciente.php — única linha nova
new RegraObservacoes(),
```

No frontend o procedimento é o mesmo: um objeto `{ campo, normalizar, validar }` adicionado a `REGRAS_PACIENTE`.

### 8.4 Limites desta aplicação do SOLID

- O OCP vale para a **validação**. Um campo que também é gravado no banco ainda exige mexer na entidade `Paciente`, no `PacientePresenter`, nos repositórios e no esquema SQL; o ganho está em não precisar alterar o validador nem o serviço de validação.
- O contrato de testes do repositório roda no SQLite e no dublê em memória. O `MysqlPacienteRepository` é exercitado pela suíte HTTP e pelo teste de fumaça, que usam o MySQL real, mas ele não passa pelos 17 casos do contrato.
- O `ErrorHandler` do projeto base monta o payload por `instanceof`; um novo formato de erro ainda exige editar o handler. Esse ponto foi mantido como estava e está fixado em `tests/grupos/erros.php`.

---

## 9. Estrutura do projeto

```
.
├── docker-compose.yml
├── backend/
│   ├── Dockerfile                     # php:8.3-apache + mod_rewrite + pdo_mysql
│   ├── bin/init-db.php                # cria as tabelas na subida do container
│   ├── database/
│   │   ├── schema.mysql.sql           # esquema usado pela aplicação (MySQL)
│   │   └── schema.sql                 # esquema SQLite, usado só nos testes
│   ├── docker/                        # vhost do Apache, php.ini, entrypoint.sh
│   ├── public/index.php               # front controller (único arquivo acessível)
│   ├── src/
│   │   ├── Bootstrap.php              # composition root
│   │   ├── Routes.php
│   │   ├── Config/  Database/  Exception/
│   │   ├── Domain/                    # Paciente, Cpf, validador, ValidationResult
│   │   │   └── Regra/                 # RegraCampo + uma regra por campo + RegrasPaciente
│   │   ├── Repository/                # interface + Mysql + Pdo (SQLite)
│   │   ├── Service/                   # regras de negócio (CPF único etc.)
│   │   ├── Controller/                # tradução HTTP <-> serviço
│   │   └── Http/                      # Request, Response, Router, Cors, ErrorHandler, Presenter
│   └── tests/                         # unidade, contrato, HTTP (sem PHPUnit)
├── frontend/
│   ├── Dockerfile                     # httpd:2.4-alpine
│   ├── public/
│   │   ├── index.html  css/style.css
│   │   └── js/
│   │       ├── api.js  config.js      # cliente HTTP (fetch injetável)
│   │       ├── validador.js           # regras de validação do navegador
│   │       ├── cpf.js  telefone.js  data.js
│   │       ├── ui.js  ui/             # formulario, tabela, mensagens
│   │       └── app.js                 # orquestração dos eventos
│   └── tests/                         # suíte do navegador, sem npm install
└── scripts/smoke-test.sh              # teste de fumaça com curl
```

---

## 10. Testes

Sem PHPUnit e sem `npm install`:

```bash
docker compose --profile testes run --rm unidade           # 121 casos (unidade + contrato)
docker compose --profile testes run --rm testes            # 58 casos (HTTP contra a API no ar)
docker compose --profile testes run --rm frontend-testes   # 91 casos (frontend)
./scripts/smoke-test.sh                                    # teste de fumaça (use Git Bash ou WSL no Windows)
```

| Suíte | Casos | O que prova |
|---|---|---|
| Unidade (backend) | 121 | CPF, validação dos oito campos, `ValidationResult`, rotas, serviço, erros HTTP e contrato do repositório (SQLite e dublê) |
| HTTP (backend) | 58 | CRUD completo, 422 por campo, CPF repetido, 404/405/415, CORS e normalização de telefone e e-mail |
| Frontend | 91 | CPF, validação, cliente HTTP, formatadores (telefone e data) e máscaras com preservação do cursor |
| Fumaça | — | Health, frontend no ar, CORS, CRUD com payload completo, 404, 405 com `Allow` |

---

## 11. Limitações e pendências conhecidas

- Projeto didático: sem autenticação, autorização, HTTPS, rate limit ou paginação.
- As credenciais do MySQL estão no `docker-compose.yml` apenas para uso local; em produção devem vir de segredos.
- CPF e RG são dados pessoais: use apenas dados fictícios (LGPD).
- O `ErrorHandler` continua traduzindo exceções por `instanceof` (ver seção 8.4).
- `display_errors` está desligado no container; detalhes de erro vão para `docker compose logs backend`.
