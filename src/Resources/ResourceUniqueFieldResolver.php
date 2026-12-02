<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

final class ResourceUniqueFieldResolver
{
    public function resolve(UniqueConstraintViolationException $exception, Model $model): ?string
    {
        $connection = $model->getConnection();
        $table = $model->getTable();
        $wrappedTable = preg_quote($connection->getQueryGrammar()->wrapTable($table), '/');

        if ($connection->getName() !== $exception->getConnectionName()
            || ! preg_match('/\A(?:insert into|update) '.$wrappedTable.'\s/i', $exception->getSql())) {
            return null;
        }

        $diagnostic = $exception->errorInfo[2] ?? null;
        if (! is_string($diagnostic)) {
            return null;
        }

        $physicalTable = $connection->getTablePrefix().Str::afterLast($table, '.');
        $driver = $connection->getDriverName();
        if ($driver === 'sqlite') {
            $column = '/\AUNIQUE constraint failed: '.preg_quote($physicalTable, '/').'\.([A-Za-z_][A-Za-z0-9_]*)\z/';

            return preg_match($column, $diagnostic, $matches) ? $matches[1] : null;
        }

        $index = match ($driver) {
            'mysql', 'mariadb' => $this->mysqlIndex($diagnostic, $physicalTable, $connection),
            'pgsql' => preg_match('/unique constraint "([^"\r\n]+)"(?:\R|\z)/', $diagnostic, $matches) ? $matches[1] : null,
            default => null,
        };

        return $index === null ? null : $this->singleIndexColumn($connection, $table, $index);
    }

    private function mysqlIndex(string $diagnostic, string $table, Connection $connection): ?string
    {
        if (! preg_match("/\bfor key '([^'\r\n]+)'\z/i", $diagnostic, $matches)) {
            return null;
        }

        $name = $matches[1];
        $separator = strrpos($name, '.');

        if ($separator === false) {
            return $name;
        }

        $qualifier = substr($name, 0, $separator);
        if ($qualifier !== $table && $qualifier !== $connection->getDatabaseName().'.'.$table) {
            return null;
        }

        return substr($name, $separator + 1);
    }

    private function singleIndexColumn(Connection $connection, string $table, string $name): ?string
    {
        try {
            $indexes = $connection->getSchemaBuilder()->getIndexes($table);
        } catch (QueryException) {
            return null;
        }

        foreach ($indexes as $index) {
            if ($index['unique'] && $index['name'] === $name && count($index['columns']) === 1) {
                return $index['columns'][0];
            }
        }

        return null;
    }
}
