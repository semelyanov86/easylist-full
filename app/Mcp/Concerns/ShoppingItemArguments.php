<?php

declare(strict_types=1);

namespace App\Mcp\Concerns;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * Поля позиции списка покупок для create-shopping-item и update-shopping-item.
 */
trait ShoppingItemArguments
{
    /**
     * @return array<string, Type>
     */
    protected function shoppingItemSchema(JsonSchema $schema, bool $creating): array
    {
        $fields = [
            'name' => $schema->string()->description('Название позиции'),
            'description' => $schema->string()->description('Описание'),
            'quantity' => $schema->integer()->min(1)->description('Количество (мин. 1, по умолчанию 1)'),
            'quantity_type' => $schema->string()->description('Единица измерения (шт, кг, л и т.п.)'),
            'price' => $schema->integer()->min(0)->description('Цена'),
            'is_starred' => $schema->boolean()->description('Помеченная позиция'),
            'is_done' => $schema->boolean()->description('Куплено'),
        ];

        if ($creating) {
            return [
                'shopping_list_id' => $schema->integer()->description('ID списка покупок (см. list-shopping-lists)')->required(),
                ...$fields,
                'name' => $fields['name']->required(),
            ];
        }

        return [
            ...$fields,
            'order_column' => $schema->integer()->min(0)->description('Порядок сортировки'),
        ];
    }
}
