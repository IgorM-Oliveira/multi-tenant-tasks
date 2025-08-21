# Backend — Laravel 8 + JWT + Multitenancy

API para gestão de tarefas multi-tenant (por empresa), com autenticação **JWT (`tymon/jwt-auth`)**, envio de **e-mail** na criação/conclusão de tarefas e **exportação** assíncrona.

## Rotas principais
- **Auth**
  - `POST /api/auth/register`
  - `POST /api/auth/login`
  - `POST /api/auth/refresh`
  - `POST /api/auth/logout`
  - `GET  /api/auth/me`
- **Tasks**
  - `GET    /api/tasks` (filtros: `status`, `priority`, `page`, `per_page`)
  - `POST   /api/tasks`
  - `GET    /api/tasks/{task}`
  - `PUT    /api/tasks/{task}`
  - `DELETE /api/tasks/{task}`
  - `POST   /api/tasks/{task}/complete`
- **Export**
  - `POST /api/tasks/export` → **202** com `export_id`
  - `GET  /api/tasks/exports/{export_id}` → **202** enquanto processa ou download quando pronto

---

## Requisitos
- Docker + Docker Compose (**Sail**) OU PHP 8+, Composer, banco (MySQL/Postgres)
- Composer

---

## Setup rápido (Sail)
```bash
cp .env.example .env

# Instalar dependências
composer install

# JWT
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
php artisan jwt:secret

# Instalar Sail (se ainda não)
php artisan sail:install

# Subir serviços
./vendor/bin/sail up -d

# Migrar e semear dados de demo
./vendor/bin/sail artisan migrate --seed
```

### SMTP de desenvolvimento
Confirme se seu Sail usa **Mailhog** ou **Mailpit**. Ajuste o `.env`:

**Mailhog**
```
MAIL_MAILER=smtp
MAIL_HOST=mailhog
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
```

**Mailpit**
```
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
```

UI: http://localhost:8025

---

## Multitenancy (como funciona)
- Tabelas possuem `company_id`.
- `Task` aplica **Global Scope** por `company_id` do usuário autenticado.
- Em `creating`, força:
  - `company_id = auth()->user()->company_id`
  - `user_id = auth()->id()`
- Route Model Binding + escopo ⇒ **404** ao acessar recurso de outra empresa.

---

## Exemplo de login (cURL) e uso do token

### Usuários de demo (seeders)
Após `--seed` você terá, por exemplo:
- **ACME**: `alice@acme.test` / `secret123`
- **BETA**: `bob@beta.test` / `secret123`

### Login
```bash
curl -X POST http://localhost/api/auth/login   -H 'Content-Type: application/json'   -d '{"email":"alice@acme.test","password":"secret123"}'
```

**Resposta esperada (exemplo):**
```json
{
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOi...",
  "token_type": "bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "name": "Alice Admin (ACME)",
    "email": "alice@acme.test",
    "company": { "id": 1, "slug": "acme", "name": "Acme Ltda" }
  }
}
```

Use o token nas próximas requisições:
```
Authorization: Bearer <access_token>
```

### Exemplos rápidos
```bash
# listar
curl -H "Authorization: Bearer <TOKEN>" http://localhost/api/tasks

# criar
curl -X POST http://localhost/api/tasks   -H 'Content-Type: application/json'   -H "Authorization: Bearer <TOKEN>"   -d '{"title":"Tarefa demo","priority":"high"}'

# concluir
curl -X POST http://localhost/api/tasks/1/complete   -H "Authorization: Bearer <TOKEN>"
```

---

## Seeders
- `DemoTenantsSeeder` → cria **ACME** e **BETA** com usuários e tarefas.
- `SampleRandomTenantsSeeder` → gera N tenants aleatórios (`SEED_TENANTS=3` por padrão).

Rodar:
```bash
./vendor/bin/sail artisan db:seed --class=DemoTenantsSeeder
./vendor/bin/sail artisan db:seed --class=SampleRandomTenantsSeeder
```

---

## Testes (PHPUnit)
No `phpunit.xml`:
```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
<env name="QUEUE_CONNECTION" value="sync"/>
```
Rodar:
```bash
./vendor/bin/sail artisan test
```

Inclui `tests/Feature/MultiTenantIsolationTest.php` para validar isolamento (404 em acessos cruzados).

---

## Problemas comuns
- **Auth guard [api] is not defined**  
  Verifique `config/auth.php`:
  ```php
  'guards' => [
    'api' => ['driver' => 'jwt', 'provider' => 'users'],
  ],
  ```
  E limpe caches: `./vendor/bin/sail artisan optimize:clear`.

- **SMTP mailhog/mailpit**  
  Ajuste `MAIL_HOST` conforme o serviço ou use `MAIL_MAILER=log` em dev.

- **Export não baixa**  
  Se estiver usando `->queue()`, rode o worker: `./vendor/bin/sail artisan queue:work`. Em dev, pode trocar por `->send()`.
