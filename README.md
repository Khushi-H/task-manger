# Task Manager (Laravel 13 + Laradock)

Laravel 13 ma banavelo nano **Task Manager** project. Laradock na containers
(**nginx, php-fpm, workspace, mysql, redis, phpmyadmin**) par chale chhe.

## Features
- Tasks: create / edit / delete / "mark done", search, filters (status, priority, category), pagination
- Categories: color sathe add / edit / delete (category delete thay to tasks rahe chhe)
- Dashboard: total / pending / in-progress / done / overdue stats — **Redis cache** ma 5 min store thay chhe,
  task badlay tyare cache automatic clear thay chhe
- `/status` page: MySQL ane Redis connect chhe ke nahi te batave chhe
- Form Request validation, Eloquent relationships, migrations, factories, seeders
- Feature tests (PHPUnit) — 18 tests

## Tech
Laravel 13 · PHP 8.3+ · MySQL · Redis (cache + session) · Blade (Vite / npm ni jarur nathi)

---

## Setup (Laradock)

> Maani lo ke tamaro Laradock folder ane `app` project folder ek j parent folder ma chhe, jem:
> ```
> C:\projects\
> ├── laradock\
> ├── app\            <- jooni welcome project (app.test)
> └── taskmanager\    <- aa navo project
> ```

### 1. Project folder muko
Zip extract karo ane `taskmanager` folder ne `laradock` ni barabar (same parent) ma muko.

### 2. Nginx site config
`taskmanager/docs/laradock/taskmanager.conf` file ne copy karo:
```
laradock/nginx/sites/taskmanager.conf
```

### 3. Hosts file
Notepad ne **Run as administrator** thi kholo ane aa file open karo:
`C:\Windows\System32\drivers\etc\hosts` — niche aa line add karo ane save karo:
```
127.0.0.1   taskmanager.test
```

### 4. Containers start karo
```
cd laradock
docker compose up -d nginx mysql redis phpmyadmin workspace php-fpm
```
(Docker Desktop ma badha containers "Running" dekhase.)

### 5. Database banavo (phpMyAdmin)
Browser ma http://localhost:8081 kholo
- Server: `mysql`  ·  Username: `root`  ·  Password: `root`
- **New** par click karo → Database name: `taskmanager` → Collation: `utf8mb4_unicode_ci` → **Create**

### 6. Nginx restart
```
docker compose restart nginx
```

### 7. Workspace container ma jao
```
docker compose exec --user=laradock workspace bash
```
(Jo user error aave to: `docker compose exec workspace bash`)

### 8. Project install karo (workspace ni andar)
```
cd taskmanager
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```
Jo "permission denied" (storage / cache) aave to:
```
chmod -R 777 storage bootstrap/cache
```

### 9. Run karo
Browser ma khol: **http://taskmanager.test**

- Dashboard: http://taskmanager.test
- Tasks: http://taskmanager.test/tasks
- Categories: http://taskmanager.test/categories
- System status (MySQL + Redis check): http://taskmanager.test/status
- phpMyAdmin: http://localhost:8081  (database `taskmanager` ma `tasks`, `categories` tables jova)

### Tests chalavo (workspace ma)
```
php artisan test
```
Tests in-memory SQLite vapre chhe, etle MySQL ne asar nathi thati.

---

## Troubleshooting

| Problem | Upay |
|---|---|
| `taskmanager.test` khulti nathi | hosts file ma line check karo; `docker compose restart nginx`; browser cache clear |
| `502 Bad Gateway` | `docker compose up -d php-fpm` — php-fpm container chalu chhe ke nahi joo |
| `SQLSTATE[HY000] [2002]` / Connection refused | `.env` ma `DB_HOST=mysql` (127.0.0.1 nahi) ane mysql container Running chhe ke joo |
| `Unknown database 'taskmanager'` | Step 5 pramane phpMyAdmin ma database banavo |
| `Access denied for user` | `.env` ma `DB_USERNAME`/`DB_PASSWORD` tamara `laradock/.env` na `MYSQL_ROOT_PASSWORD` sathe match karo |
| Redis error / `Class "Redis" not found` | redis container chalu karo; workspace ma `php -m | grep redis` check karo |
| `.env` badlya pachhi asar nathi | `php artisan config:clear` |
| Sab reset karvu chhe | `php artisan migrate:fresh --seed` |

## Folder structure (mukhya files)
```
app/Models/            Task.php, Category.php
app/Http/Controllers/  DashboardController, TaskController, CategoryController, StatusController
app/Http/Requests/     TaskRequest, CategoryRequest   (validation)
app/Services/          DashboardStats.php             (Redis cache logic)
database/migrations/   categories, tasks tables
database/seeders/      demo data
resources/views/       Blade templates
routes/web.php         badha routes
tests/Feature/         PHPUnit tests
docs/laradock/         nginx site config
```
