# Research & Architectural Decisions: Clientes

## 1. Padrão de rotas e views: RESTful (`001`/`002`/`004`) × legado (`003`)

- **Decision**: Adotar o padrão RESTful nomeado das features `001-categorias`, `002-produtos` e `004-formas-pagamento`: `/clientes`, `/clientes/novo`, `POST /clientes`, `/clientes/{cliente}`, `/clientes/{cliente}/editar`, `PUT /clientes/{cliente}` e `DELETE /clientes/{cliente}`, com views organizadas em `resources/views/clientes/{index,form,_form,show}.blade.php`.
- **Rationale**:
  1. Evita exclusão via requisição `GET` (presente apenas na `003-fornecedores` legada), garantindo proteção CSRF obrigatória com `@method('DELETE')`.
  2. Mantém route model binding automático (`Cliente $cliente`), retornando `404` de forma nativa para identificadores inexistentes.
  3. Alinha-se às orientações de usar `001` e `004` como referência de padrão.
- **Alternatives considered**: Replicar as rotas legadas `/cliente/listar` e `GET /cliente/excluir/{id}` da Spec 003 — rejeitada por ser menos segura (sem proteção CSRF na exclusão) e divergir do padrão consolidado nas demais Specs do projeto.

## 2. Regras de validação e limites de campos (Clarificações Q1:A e Q2:A)

- **Decision**: Validar em `ClienteRequest`:
  - `nome`: `required`, `string`, `max:255`
  - `documento`: `required`, `string`, `max:30`
  - `email`: `required`, `string`, `email:rfc`, `max:255`
  - `endereco`: `required`, `string`, `max:255`
  - `telefone`: `required`, `string`, `max:30`
  Sem índices `unique` no banco nem regras `unique` no Form Request, e sem algoritmo de CPF/CNPJ.
- **Rationale**: Confirmado em Q1:A e Q2:A em 2026-12-12. Mantém simetria exata com `FornecedorRequest` (`003-fornecedores`), assegura e-mail sintaticamente válido para o envio de e-mail da Spec 011 e respeita a regra de não inventar unicidade ou restrições não pedidas pelo professor.
- **Alternatives considered**: Validação algorítmica de CPF/CNPJ ou `unique:cliente,documento` — rejeitadas conforme decisão de clarificação.

## 3. Proteção defensiva na exclusão frente às Specs futuras 011 e 012 (Clarificação Q3:A)

- **Decision**: Em `ClienteController::destroy()`, executar a exclusão dentro de `DB::transaction()` verificando previamente, para cada tabela futura esperada (`venda`, `conta_receber`), se `Schema::hasTable($tabela)` e `Schema::hasColumn($tabela, 'cliente_id')` são verdadeiros e se existe registro com `cliente_id = $cliente->id`. Caso exista vínculo, cancelar a exclusão e redirecionar para `clientes.index` com mensagem `error` na sessão.
- **Rationale**:
  1. Segue o mesmo padrão comprovado de `CategoriaController::destroy()` na Spec `001-categorias`.
  2. Não antecipa migrations, models nem relacionamentos Eloquent das Specs 011 e 012.
  3. A checagem adicional de `Schema::hasColumn($tabela, 'cliente_id')` protege contra qualquer divergência transitória enquanto os nomes definitivos das colunas são confirmados nas especificações 011 e 012.
- **Alternatives considered**: Exclusão direta sem verificação — rejeitada conforme decisão Q3:A.

## 4. Paginação em português e ordenação

- **Decision**: Ordenar a listagem com `Cliente::query()->orderBy('nome')->orderBy('id')->paginate(10)`, exibindo o resumo `Mostrando {{ $clientes->firstItem() ?? 0 }} a {{ $clientes->lastItem() ?? 0 }} de {{ $clientes->total() }} resultados` e reutilizando a view `pagination.produtos` com `['ariaLabel' => 'Paginação de clientes']`.
- **Rationale**: Reaproveita o componente de paginação em português já adotado por `produtos/index.blade.php` e `compras/index.blade.php`, garantindo consistência visual, acessibilidade em português e zero duplicação.
- **Alternatives considered**: Criar uma cópia `resources/views/pagination/clientes.blade.php` — rejeitada por duplicação desnecessária (Constitution VI).
