# YummyNClub Backend

Backend da plataforma YummyNClub construído com Laravel 12.

## Stack Tecnológica

- **PHP**: 8.2
- **Framework**: Laravel 12
- **Banco de Dados**: PostgreSQL via Supabase
- **Autenticação**: Laravel Sanctum (JWT)
- **Pagamentos**: Stripe (Laravel Cashier)
- **Cache/Filas**: Redis

## Requisitos

- PHP 8.2+
- Composer
- PostgreSQL 15+
- Redis

## Instalação

### Local (sem Docker)

1. Instalar dependências:
```bash
composer install
```

2. Copiar arquivo de ambiente:
```bash
cp .env.example .env
```

3. Gerar chave da aplicação:
```bash
php artisan key:generate
```

4. Configurar variáveis de ambiente no `.env`:
   - Configurar conexão com PostgreSQL
   - Configurar Redis
   - Configurar Stripe (chaves de teste)

5. Executar migrations:
```bash
php artisan migrate
```

6. Iniciar servidor de desenvolvimento:
```bash
php artisan serve
```

### Docker

O projeto está configurado para funcionar com Docker Compose. Veja o `docker-compose.yml` na raiz do projeto.

## Estrutura do Projeto

```
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/
│   │   │   │   ├── V1/
│   │   │   │   │   ├── Auth/
│   │   │   │   │   ├── Subscriptions/
│   │   │   │   │   ├── Partners/
│   │   │   │   │   └── Validations/
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Models/
│   ├── Services/
│   └── Jobs/
├── database/
│   ├── migrations/
│   └── seeders/
├── routes/
│   └── api.php
└── tests/
```

## API Endpoints

A API está versionada em `/api/v1/`.

### Autenticação
- `POST /api/v1/auth/register` - Registrar novo usuário
- `POST /api/v1/auth/login` - Login
- `POST /api/v1/auth/logout` - Logout
- `POST /api/v1/auth/refresh` - Refresh token

### Assinaturas
- `GET /api/v1/subscriptions` - Listar assinaturas
- `POST /api/v1/subscriptions` - Criar assinatura
- `GET /api/v1/subscriptions/{id}` - Detalhes da assinatura
- `DELETE /api/v1/subscriptions/{id}` - Cancelar assinatura

### Parceiros
- `GET /api/v1/partners` - Listar parceiros
- `GET /api/v1/partners/{id}` - Detalhes do parceiro

### Validações
- `POST /api/v1/validations` - Criar validação

## Configuração

### Variáveis de Ambiente Importantes

```env
# Database
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=yummynclub
DB_USERNAME=postgres
DB_PASSWORD=postgres

# Stripe
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...

# Redis
REDIS_HOST=redis
REDIS_PORT=6379
```

## Testes

```bash
php artisan test
```

## Documentação

Consulte a documentação completa em `docs/backend/README.md`.
