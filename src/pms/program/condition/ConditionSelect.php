<?php

namespace pms\program\condition;

use InvalidArgumentException;
use LogicException;
use think\Collection;
use think\db\BaseQuery;
use think\db\Raw;
use think\facade\Db;

/** 将 super-condition 表达式转换为目标表查询并执行。 */
class ConditionSelect
{
    /** @var array<string, ConditionModelInterface> 按表达式的 item 注册条件项。 */
    private array $conditions = [];

    private ?array $groups = null;
    private ?string $table = null;
    private string|array|Raw|bool|null $fields = null;

    /**
     * 设置 super-condition 保存的 JSON 或已解码的表达式。
     *
     * @throws \JsonException
     * @throws InvalidArgumentException
     */
    public function setExpression(array|string $expression): static
    {
        $this->groups = ConditionExpression::validate($expression)['groups'];

        return $this;
    }

    /**
     * 注册回调实例或可无参构造的回调类。
     *
     * @param ConditionModelInterface|class-string<ConditionModelInterface> $condition
     */
    public function addCondition(ConditionModelInterface|string $condition): static
    {
        if (is_string($condition)) {
            if (!is_subclass_of($condition, ConditionModelInterface::class)) {
                throw new InvalidArgumentException('查询项类必须实现 ConditionModelInterface。');
            }

            $condition = new $condition();
        }

        $name = $condition->getName();
        if ($name === '') {
            throw new InvalidArgumentException('查询项的注册键不能为空。');
        }
        if (isset($this->conditions[$name])) {
            throw new InvalidArgumentException("查询项已注册：{$name}");
        }

        $this->conditions[$name] = $condition;

        return $this;
    }

    /** 设置用于执行查询的目标表名，由服务端指定。 */
    public function setTable(string $table): static
    {
        if (trim($table) === '') {
            throw new InvalidArgumentException('目标表名不能为空。');
        }

        $this->table = $table;

        return $this;
    }

    /** 按 ThinkORM field 的格式指定返回字段，省略参数时返回全部字段。 */
    public function field(string|array|Raw|bool|null $field = null): static
    {
        $this->fields = $field;

        return $this;
    }

    /** 执行目标表查询，忽略回调返回 null 的规则和没有有效规则的组。 */
    public function select(): Collection
    {
        if ($this->table === null || $this->groups === null) {
            throw new LogicException('执行条件查询前需要设置目标表和条件表达式。');
        }

        $groups = $this->resolveGroups();
        $query = Db::table($this->table);

        if ($this->fields !== null) {
            $query->field($this->fields);
        }

        if ($groups !== []) {
            $query->where(function (BaseQuery $expression) use ($groups): void {
                foreach ($groups as $group) {
                    $expression->whereOr(function (BaseQuery $groupQuery) use ($group): void {
                        $or = $group['logic'] === 'or';
                        foreach ($group['predicates'] as $predicate) {
                            $predicate->apply($groupQuery, $or);
                        }
                    });
                }
            });
        }

        return $query->select();
    }

    /** @return list<array{logic: 'and'|'or', predicates: list<ConditionQuery>}> */
    private function resolveGroups(): array
    {
        $groups = [];
        foreach ($this->groups as $group) {
            $predicates = [];
            foreach ($group['rules'] as $rule) {
                $item = $rule['item'];
                $model = $this->conditions[$item] ?? throw new InvalidArgumentException("查询项未注册：{$item}");
                $callback = ConditionExpression::OPERATORS[$rule['operator']];
                $predicate = $model->{$callback}($rule['value'] ?? null, $item, $rule['subItem'] ?? null);
                if ($predicate !== null) {
                    $predicates[] = $predicate;
                }
            }

            if ($predicates !== []) {
                $groups[] = ['logic' => $group['logic'], 'predicates' => $predicates];
            }
        }

        return $groups;
    }
}
