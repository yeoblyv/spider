---
id: architecture.persistence
title: Persistence
slug: /architecture/persistence
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / [Architecture](./README.md) / **Persistence**

# Persistence

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

`Spider\Database\DatabaseInterface` is the whole contract a data layer needs: run a parameterized query, manage a transaction. `Query` is a fluent builder on top of it; `MigrationRunner`/`SeederRunner` manage schema and fixtures; `ConnectionManager` resolves more than one named connection when an application needs one. Data Mapper over Active Record is a settled decision (ADR-0003) — nothing here gives a model object a `save()` method or static finder; persistence is always something a caller does *to* data, not something data does to itself.

## On this page

- [Overview](#overview)
- [Conditions](#conditions)
- [Values are bound, identifiers are allow-listed](#values-are-bound-identifiers-are-allow-listed)
- [Transactions](#transactions)
- [Connection options](#connection-options)
- [Migrations](#migrations)
- [Console commands](#console-commands)
- [Multiple connections](#multiple-connections)
- [API](#api)
- [See also](#see-also)
- [References](#references)

---

## Overview

```php
$user = $query->table('users')->where('email', $email)->first();

$posts = $query->table('posts')
    ->join('users', 'posts.author_id', '=', 'users.id')
    ->where('posts.published', true)
    ->orderBy('posts.created_at', 'DESC')
    ->paginate(perPage: 20, page: 2);
```

`Query` wraps one `DatabaseInterface` connection and builds `SELECT`/`INSERT`/`UPDATE`/`DELETE` SQL from fluent calls. `$query` above is an entry point: a `Query` without a table, constructed as `new Query($db)` or injected by the container. Every `table()` call returns a new `Query` for one statement and leaves the entry point unchanged, so the second statement does not inherit the first one's `email` condition, and one entry point can be shared by any number of services. Clause methods (`select()`, the `where` family, `join()`, `orderBy()`, `limit()`, `offset()`) and terminal methods (`get()`, `first()`, `paginate()`, `insert()`, `update()`, `delete()`, and the aggregates `count()`, `sum()`, `avg()`, `min()`, `max()`) throw `\LogicException` on an instance without a table. Build on the query `table()` returns; calling `$query->table('posts')` and then `$query->where(...)` throws.

Clause methods modify the query they are called on and return it; `clone` a query to build two statements from a common start. A terminal call executes the statement. `paginate()` runs a second, `LIMIT`/`OFFSET`-free count query with the same conditions and joins, since a page's row count is never the total across every page.

## Conditions

```php
$query->table('articles')
    ->whereNull('deleted_at')
    ->whereIn('category_id', $categoryIds)
    ->whereGroup(fn (Query $q) => $q->where('title', 'LIKE', $term)->orWhere('content', 'LIKE', $term))
    ->get();
// WHERE `deleted_at` IS NULL AND `category_id` IN (?, ?) AND (`title` LIKE ? OR `content` LIKE ?)
```

| Method | Adds |
| --- | --- |
| `where($column, $value)` | `$column = ?`, combined by `AND` |
| `where($column, $operator, $value)` | `$column <operator> ?` with an operator from `ComparisonOperator` (`=`, `!=`, `<`, `<=`, `>`, `>=`, `LIKE`, `NOT LIKE`) |
| `orWhere(...)` | the same comparison, combined by `OR` |
| `whereNull($column)`, `whereNotNull($column)` | `IS NULL`, `IS NOT NULL` |
| `whereIn($column, $values)`, `whereNotIn($column, $values)` | `IN (?, ...)`, `NOT IN (?, ...)` |
| `whereGroup($callback)`, `orWhereGroup($callback)` | the conditions `$callback` adds to a new `Query` on the same table, in parentheses, combined by `AND` or `OR` |

Conditions combine with SQL precedence: `AND` binds tighter than `OR`, so `where('a', 1)->where('b', 2)->orWhere('c', 3)` means `(a AND b) OR c`. Use a group for anything else. A group callback may only add conditions; columns, joins, order and limits belong on the outer query. A group without conditions adds nothing.

**Null.** SQL never matches `column = NULL`, so `where()` and `orWhere()` do not compile it. A null value in the two-argument form or with `=` becomes `IS NULL`, and with `!=` becomes `IS NOT NULL`; any other operator with null throws `\InvalidArgumentException`. `whereNull()` and `whereNotNull()` say the same thing explicitly.

**Lists.** `whereIn()` with an empty list matches no row, and `whereNotIn()` with an empty list excludes nothing; neither produces the invalid `IN ()`. A null inside the list throws `\InvalidArgumentException`, because `IN` never matches it and `NOT IN` with a null matches no row at all; use `whereNull()` or `whereNotNull()` instead. Like any comparison, `NOT IN` does not match rows whose column is `NULL`. Every list value is a separate bound parameter and lists are not split into batches, so a statement must stay under the driver's placeholder limit (65535 per statement on MySQL); query a long list in chunks yourself.

## Values are bound, identifiers are allow-listed

Two different threats need two different defenses, and `Query` never conflates them. A **value**, anything a user actually types like the `$email` above, is always a bound parameter, never concatenated into SQL: each condition holds its SQL fragment with `?` placeholders and its own bindings, and the bindings are passed to the driver in the order the placeholders appear. `update()` binds its `SET` values first, then the `WHERE` values.

An **identifier**, a table or column *name*, can't be bound as a parameter the same way (`?` stands in for a value, not a name), so `Identifier::quote()` validates it against a strict pattern (`[A-Za-z_][A-Za-z0-9_]*`, optionally `table.column`) before it ever reaches SQL, and throws `\InvalidArgumentException` for anything else. Every method that accepts a column or table name routes through it: `table()`, `select()`, every `where` method, `join()`, `orderBy()`, the aggregates, and the keys of `insert()`/`update()`'s data arrays. Comparison operators and `join()`'s type go through the same allow-list discipline, against the `ComparisonOperator`/`JoinType` enums, so `where($col, $userSuppliedOperator, $value)` can't smuggle in arbitrary SQL either.

## Transactions

`DatabaseInterface::transaction(callable $callback): mixed` is the one API an application needs for multi-statement atomicity:

```php
$db->transaction(function () use ($db, $fromId, $toId, $amount) {
    $db->query('UPDATE accounts SET balance = balance - ? WHERE id = ?', [$amount, $fromId]);
    $db->query('UPDATE accounts SET balance = balance + ? WHERE id = ?', [$amount, $toId]);
});
```

Commits on a normal return, rolls back and re-throws on any exception. `TransactionalTrait` (shared by every `DatabaseInterface` implementation) tracks nesting depth so a `transaction()` call made from inside another one joins the outer transaction instead of starting a new one — a repository method that wraps its own writes in `transaction()` composes safely with a caller that's already inside one.

MySQL DDL statements implicitly commit the active transaction. `inTransaction()` lets the shared trait avoid calling `commit()` or `rollBack()` after that boundary, and statements that follow the DDL run in autocommit mode. DDL is therefore not a substitute for an application transaction.

`MySQL\Connection` connects lazily, on the first `query()`/`transaction()` call, not in its constructor — building the connection object (e.g. while assembling a request pipeline) never touches the network, so an unreachable database fails from inside whatever try/catch is already handling that request rather than aborting bootstrap before any error handling exists. Driver exceptions are logged with full detail and re-thrown as a generic `\RuntimeException`, so a raw PDO message — which can reference schema or connection details — never reaches a caller or an error page.

## Connection options

`MySQL\Connection` takes an optional `ConnectionOptions` as its last argument. The skeleton builds it from `DB_SOCKET`, `DB_SSL_CA`, `DB_SSL_VERIFY` and `DB_PERSISTENT` (see [Installation](../getting-started/installation.md#database-connection)):

```php
use Spider\Database\MySQL\Connection;
use Spider\Database\MySQL\ConnectionOptions;

$db = new Connection($host, $database, $user, $password, $port, $logger, new ConnectionOptions(
    sslCa: '/etc/mysql/ca.pem',
));
```

- **Unix socket.** `unixSocket` connects through the server's socket file instead of TCP; host and port are then not used.
- **TLS.** `sslCa` names the CA certificate file that signed the server's certificate and turns TLS on. The server certificate and its host name are verified against it unless `sslVerifyServerCert` is `false`, which still encrypts but accepts any certificate. Without `sslCa` the connection is not encrypted, so set it whenever the database is reached over a network you do not control. The TLS options need the `pdo_mysql` extension.
- **Persistent connections.** Off by default: each request opens its own connection and closes it at the end. `persistent: true` lets PHP keep the connection open for the next request served by the same process, which saves the connect and TLS handshake but has two costs. With PHP-FPM every worker holds a connection whether it is busy or not, so `max_connections` on the server must cover all workers of all application servers. And the next request inherits the session state the previous one left behind: user variables, session settings such as `SET time_zone`, temporary tables and named locks taken with `GET_LOCK()`. Turn it on only when connection setup is a measured bottleneck and no code relies on a clean session.

## Migrations

A migration is a `MigrationInterface` instance (`up()`/`down()`), returned directly from a migration file — typically an anonymous class — rather than discovered by guessing a class name from a filename:

```php title="migrations/2026_08_01_000000_create_posts_table.php"
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db): void
    {
        $db->query('CREATE TABLE posts (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL)');
    }

    public function down(DatabaseInterface $db): void
    {
        $db->query('DROP TABLE posts');
    }
};
```

`MigrationRegistry` collects these from one or more registered directories, keyed by version (the filename's leading timestamp). `MigrationRunner::up()` applies every version not yet recorded in its own `migrations` tracking table, in version order, and returns the versions applied by that call. `down($steps)` rolls back up to the requested number of migrations in reverse application order and returns the versions it rolled back. Both operations use a migration lock when one is configured. Migrations run outside a wrapper transaction because MySQL DDL commits implicitly. A version is recorded only after its `up()` method succeeds. `down()` refuses (`MigrationException`) to roll back a version whose file is no longer present on disk, since there'd be nothing to run. `SeederRunner` follows the identical shape for fixture data, one transaction per seeder.

### Recovering from a failed migration

When a migration fails, its version stays Pending. On MySQL, statements before the failing statement may already be committed, so inspect the schema and either revert or finish the partial change by hand, or update the migration to tolerate an already-applied statement such as `CREATE TABLE IF NOT EXISTS`, before running the migration again. Insert a version row by hand only when the migration was fully completed by hand.

## Console commands

The application console registers the migration and seeding commands below.
They return exit code `0` on success and `1` on a validation, lock or database
failure; command boundaries catch failures so a terminal never receives a PHP
stack trace.

| Command | Purpose |
| --- | --- |
| `php bin/spider migrate` | Apply every pending framework and application migration. |
| `php bin/spider migrate:status` | Show every discovered migration as `Applied` or `Pending`. |
| `php bin/spider migrate:rollback [--step=N]` | Roll back the most recently applied migration(s). |
| `php bin/spider db:seed` | Run application seeders in filename order. |

Framework migrations are read from the package's `Security/Token/Migrations`,
`Security/Auth/Throttle/Migrations`, `Http/RateLimit/Migrations`,
`Queue/Migrations` and `Compliance/Consent/Migrations` directories. They are
read-only package files; application migrations live in
`Private/App/Database/Migrations` and must be created with `make:migration`.

Each application seeder is one PHP file under
`Private/App/Database/Seeders` returning a `SeederInterface` instance. Files run
in lexicographic filename order, and each seeder runs in its own transaction.

## Multiple connections

`ConnectionManager` resolves connections by name, lazily and once each — a factory registered under a name isn't invoked until the first `connection($name)` call, and the result is memoized:

```php
$connections->register('default', fn () => new MySQL\Connection(...));
$connections->register('reporting', fn () => new MySQL\Connection(/* read replica */));

$connections->connection('reporting')->query('SELECT ...');
```

Connections are never shared globally — a `ConnectionManager` instance is itself an explicit dependency, injected wherever an application needs to pick a connection by name, not a static registry any code can reach into.

## API

- [`DatabaseInterface`](../api/databaseinterface.md)
- [`Query`](../api/query.md)
- [`Identifier::quote()`](../api/identifier.md#identifier-quote)
- [`MigrationRunner`](../api/migrationrunner.md) / [`MigrationInterface`](../api/migrationinterface.md)
- [`ConnectionManager`](../api/connectionmanager.md)
- [`ConnectionOptions`](../api/connectionoptions.md)

## See also

- [Kernel](./kernel.md)
- [Container](./container.md)

## References

- [R1]: ../roadmap.md#2-persistence "Development Plan & Capability Register — Persistence"
- [R2]: ../adr/0003-persistence-pattern.md "ADR-0003 — Data Mapper over Active Record"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
