<?php

namespace JordJD\uxdm\Objects\Sources;

use Illuminate\Support\Arr;
use JordJD\uxdm\Interfaces\SourceInterface;
use JordJD\uxdm\Objects\DataItem;
use JordJD\uxdm\Objects\DataRow;

class EloquentSource implements SourceInterface
{
    private $model;
    private $queryCallback;
    private $fields = [];
    private $perPage = 10;

    public function __construct($eloquentModelClassName, $queryCallback = null)
    {
        $this->model = new $eloquentModelClassName();
        $this->queryCallback = $queryCallback;

        $query = $this->model->query();

        if (is_callable($this->queryCallback)) {
            $queryCallback = $this->queryCallback;
            $queryCallback($query);
        }

        $firstRecord = $query->first();

        $this->fields = $firstRecord
            ? array_keys($firstRecord->getAttributes())
            : $this->model->getConnection()->getSchemaBuilder()->getColumnListing($this->model->getTable());
    }

    public function getDataRows(int $page = 1, array $fieldsToRetrieve = []): array
    {
        $offset = ($page - 1) * $this->perPage;

        $query = $this->model->query()->offset($offset)->limit($this->perPage);

        if (is_callable($this->queryCallback)) {
            $queryCallback = $this->queryCallback;
            $queryCallback($query);
        }

        $records = $query->get();

        $dataRows = [];

        foreach ($records as $record) {
            $attributes = Arr::dot($record->toArray());
            $dataRow = new DataRow();
            foreach ($fieldsToRetrieve as $key) {
                if (in_array($key, $fieldsToRetrieve) && array_key_exists($key, $attributes)) {
                    $dataRow->addDataItem(new DataItem($key, $attributes[$key]));
                }
            }
            $dataRows[] = $dataRow;
        }

        return $dataRows;
    }

    public function getFields(): array
    {
        return $this->fields;
    }

    public function countDataRows(): int
    {
        $query = $this->model->query();

        if (is_callable($this->queryCallback)) {
            $queryCallback = $this->queryCallback;
            $queryCallback($query);
        }

        return $query->count();
    }

    public function countPages(): int
    {
        return ceil($this->countDataRows() / $this->perPage);
    }
}
