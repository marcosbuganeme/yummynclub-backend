# Configuração do Supabase PostgreSQL

## ✅ Configuração Realizada

O projeto já está configurado para usar PostgreSQL do Supabase. As seguintes alterações foram feitas:

1. **`.env`** - Configurado para usar PostgreSQL
2. **`config/database.php`** - Atualizado para usar PostgreSQL por padrão e SSL obrigatório

## 🔧 Próximos Passos

### 1. Instalar a Extensão PostgreSQL do PHP

Você precisa instalar a extensão `pdo_pgsql` do PHP. Execute um dos comandos abaixo dependendo do seu sistema:

**Ubuntu/Debian:**
```bash
sudo apt-get update
sudo apt-get install php8.2-pgsql
```

**Após instalar, reinicie o servidor PHP (se estiver usando):**
```bash
sudo systemctl restart php8.2-fpm  # Se usar PHP-FPM
# ou reinicie seu servidor web (Apache/Nginx)
```

**Verificar se foi instalado:**
```bash
1HdU5NzWiiMrocmf
```

Você deve ver `pgsql` e `pdo_pgsql` na lista.

### 2. Testar a Conexão

Após instalar a extensão e configurar a senha, teste a conexão:

```bash
cd backend
php artisan migrate:status
```

Se funcionar, você verá a lista de migrations. Se houver erro, verifique:
- Se a extensão `pdo_pgsql` está instalada
- Se as credenciais estão corretas no `.env`
- Se o host do Supabase está acessível

### 3. Executar as Migrations

Depois que a conexão estiver funcionando:

```bash
php artisan migrate
```

## 🔒 Segurança

- **NUNCA** commite o arquivo `.env` no Git
- O `.env` já está no `.gitignore`
- Use variáveis de ambiente em produção
- Mantenha a senha do banco segura

## 📝 Configuração Atual

As seguintes configurações estão ativas:

- **Driver:** PostgreSQL (`pgsql`)
- **Host:** `db.rwmdwvuqsktxexmrjgmj.supabase.co`
- **Porta:** `5432`
- **Database:** `postgres`
- **Usuário:** `postgres`
- **SSL Mode:** `require` (obrigatório para Supabase)

## 🆘 Troubleshooting

### Erro: "could not find driver"
- **Causa:** Extensão `pdo_pgsql` não instalada
- **Solução:** Instale a extensão conforme passo 1

### Erro: "password authentication failed"
- **Causa:** Credenciais incorretas no `.env`
- **Solução:** Verifique as credenciais no Dashboard do Supabase

### Erro: "could not connect to server"
- **Causa:** Host inacessível ou firewall bloqueando
- **Solução:** Verifique se o host do Supabase está correto e acessível

### Erro: "SSL connection required"
- **Causa:** SSL não configurado corretamente
- **Solução:** O `config/database.php` já está configurado com `sslmode: require`

## 📚 Recursos

- [Documentação do Supabase](https://supabase.com/docs)
- [Laravel Database Configuration](https://laravel.com/docs/database)
- [PostgreSQL PHP Extension](https://www.php.net/manual/en/book.pgsql.php)

