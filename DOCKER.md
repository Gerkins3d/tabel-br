# Запуск проекта через Docker

## 1. Запуск контейнеров

В корне проекта выполните:

```bash
docker compose down
docker compose up -d --build
```

> После изменений в Dockerfile или docker-compose.yml нужен `--build`.

- `--build` — собирает образ PHP с расширениями mysqli и zip при первом запуске
- `-d` — фоновый режим

## 2. Импорт схемы БД

Схема `db_schema.sql` **импортируется автоматически** при первом запуске MySQL:  
файл монтируется в `/docker-entrypoint-initdb.d/`, и MySQL выполняет его при инициализации.

Если контейнер MySQL уже существовал ранее (есть volume), пересоздайте контейнеры с очисткой данных:

```bash
docker compose down -v
docker compose up -d --build
```

`-v` удаляет volume с данными MySQL, при следующем `up` схема применится заново.

## 3. Ручной импорт (если нужно)

Если нужно импортировать в уже работающую БД:

```bash
docker compose exec mysql mysql -u br_user -pbr_password br_tabel < db_schema.sql
```

Или через интерактивную консоль MySQL:

```bash
docker compose exec mysql mysql -u br_user -pbr_password br_tabel
```

Затем в консоли MySQL:

```sql
source /docker-entrypoint-initdb.d/01-schema.sql
```

> В контейнере файл смонтирован как `01-schema.sql`. Для ручного импорта из хоста используйте путь к файлу на вашем диске, например:  
> `docker compose exec -T mysql mysql -u br_user -pbr_password br_tabel < db_schema.sql`

## 4. Доступ к приложению

После запуска:

- Приложение: http://localhost:8080/
- MySQL: localhost:3306 (user: `br_user`, password: `br_password`)

## 5. Первый запуск

1. Откройте: http://localhost:8080/install.php  
2. Задайте пароль администратора и выполните установку.  
3. Войдите: http://localhost:8080/login.php (логин: `admin`).

## 6. Остановка и очистка

```bash
# Остановить
docker compose down

# Остановить и удалить данные MySQL
docker compose down -v
```
