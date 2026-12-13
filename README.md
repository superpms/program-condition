# program-condition

SuperPMS 的条件 Composer 包。`super-condition` 保存的表达式有两种执行模式：数据库模式转换为 ThinkORM 查询，返回指定表的记录；直接计算模式按计算数据、计算符、计算值得出布尔结果。

## 安装

```sh
composer require superpms/program-condition
```

需要 PHP 8.2 或更高版本和 ThinkORM 4.x。调用前由宿主配置 ThinkORM 默认数据库连接。

## 查询

下面的示例将前端的 `field/amount >= 1000` 映射到目标表的 `amount` 字段。

```php
use pms\program\condition\ConditionModel;
use pms\program\condition\ConditionQuery;
use pms\program\condition\ConditionSelect;

$form = new class extends ConditionModel {
    protected string $name = 'field';

    public function callableGreaterThanOrEqual(mixed $value, string $item, ?string $subItem = null): ?ConditionQuery
    {
        return $subItem === 'amount' ? new ConditionQuery('amount', '>=', $value) : null;
    }
};

$expression = [
    'logic' => 'or',
    'groups' => [[
        'logic' => 'and',
        'rules' => [[
            'item' => 'field',
            'subItem' => 'amount',
            'operator' => '>=',
            'value' => 1000,
        ]],
    ]],
];

$rows = (new ConditionSelect())
    ->setExpression($expression)
    ->addCondition($form)
    ->setTable('orders')
    ->field(['id', 'amount'])
    ->select();
```

- `setExpression()` 接受前端保存的 JSON 字符串或等价 PHP 数组。顶层以 `or` 连接各组。单组可用 `and` 或 `or`，多组的组内关系为 `and`。
- `addCondition()` 接受实现 `ConditionModelInterface` 的实例，也接受可无参构造的类名。`getName()` 对应前端规则的 `item`。同名注册、未知查询项或操作符会抛出异常。
- `callable*` 返回目标表上的 `ConditionQuery`。例如，标签回调查出匹配的目标记录 ID 后，可以返回 `new ConditionQuery('id', 'IN', $matchingIds)`。`IN []` 匹配零条记录。
- 回调返回 `null` 时跳过该规则。没有有效规则的组也会跳过。所有规则都被跳过时，查询指定表的全部记录。
- `field()` 接受 ThinkORM 的字段参数，包括逗号分隔字符串、数组、关联数组别名、`Raw` 和 `true`。省略 `field()` 或无参调用时返回全部字段。`select()` 返回 ThinkORM `Collection`。

## 表达式校验

`ConditionExpression::validate($expression)` 接受 JSON 字符串、PHP 数组，校验分组、组内逻辑、查询项和操作符，返回解码后的表达式。`ConditionExpression::OPERATORS` 为 16 个操作符与数据库模式回调方法的对应表。

## 直接计算

```php
use pms\program\condition\ConditionCompute;

ConditionCompute::compare(10, '>', 9);                         // true
ConditionCompute::compare(101, 'contains', [101, 102]);        // true
ConditionCompute::compare(5, 'between', ['start' => 1, 'end' => 5]); // true

ConditionCompute::evaluate($expression, ['field' => ['amount' => 1200]]);
```

- `evaluate()` 的规则左值取数据中 `item` 与 `subItem` 以点拼接的路径，路径不存在时为 `null`，右值取 `value`。没有条件组时返回 `true`。
- 比较类操作符要求计算数据与计算值同为数值、同为字符串；`=`、`!=` 对其他标量做严格比较。
- `contains` 对标量判断是否在计算值数组中，对数组判断是否有交集；`contains-all` 要求计算值每项都在数据数组中；`between` 取 `{start, end}` 闭区间。
- `is-empty` 把 `null`、空字符串、空数组视为空；`is-null` 只判断 `null`。

## 许可

Apache-2.0，见 `LICENSE.txt`。
