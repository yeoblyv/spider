# Spider application skeleton

The starting point for an application built on the [Spider](https://github.com/yeoblyv/spider)
PHP framework.

## Create a project

```bash
composer create-project yeoblyv/spider-skeleton my-app
cd my-app
php -S localhost:8000 -t Public Public/index.php
```

`create-project` copies `.env.example` to `.env` and fills `APP_KEY` with a
fresh random key. The welcome page, the sign-in form and `/api/v1/health`
work without a database. For the sample search page, set your database
credentials in `.env`, create the database, then run:

```bash
php bin/spider migrate
php bin/spider db:seed
```

## Layout

| Path | Purpose |
| --- | --- |
| `Private/App/` | Application code in the `App\` namespace: controllers and views |
| `Private/Configs/` | `config.ini` and `conf.json` |
| `Private/Lang/` | Translation messages, one directory per locale |
| `Public/` | Web root; `index.php` is the HTTP front controller |
| `bootstrap.php` | Builds and returns the container shared by `Public/index.php` and `bin/spider` |
| `bin/spider` | Console entry point |
| `deploy/` | nginx and Apache configuration templates |
| `scripts/` | `setup-nginx.sh` and `setup-apache.sh` render the templates for the local machine |

Runtime data (`Private/Cache/`, `Private/Logs/`, `Private/Storage/`) is created
on demand and ignored by git. Nothing is ever written into `vendor/`, so the
framework can be updated with `composer update yeoblyv/spider` without touching
your files.

## Documentation

See the framework documentation at
<https://github.com/yeoblyv/spider/tree/main/docs>.

## License

MIT
