<?php

namespace pms\program\condition;

use InvalidArgumentException;

/** super-condition 表达式结构与操作符目录，数据库模式与直接计算模式共用。 */
final class ConditionExpression
{
    /** 表达式操作符对应数据库模式的回调方法。 */
    public const OPERATORS = [
        '=' => 'callableEqual',
        '!=' => 'callableNotEqual',
        '>' => 'callableGreaterThan',
        '>=' => 'callableGreaterThanOrEqual',
        '<' => 'callableLessThan',
        '<=' => 'callableLessThanOrEqual',
        'contains' => 'callableContains',
        'not-contains' => 'callableNotContains',
        'contains-all' => 'callableContainsAll',
        'text-contains' => 'callableTextContains',
        'text-not-contains' => 'callableTextNotContains',
        'between' => 'callableBetween',
        'is-empty' => 'callableIsEmpty',
        'is-not-empty' => 'callableIsNotEmpty',
        'is-null' => 'callableIsNull',
        'is-not-null' => 'callableIsNotNull',
    ];

    /**
     * 校验分组、组内逻辑、查询项与操作符，返回解码后的表达式。
     *
     * @param array|string $expression 已解码数组、JSON 字符串
     * @return array{logic: 'or', groups: list<array{logic: 'and'|'or', rules: list<array>}>}
     * @throws \JsonException
     */
    public static function validate(array|string $expression): array
    {
        if (is_string($expression)) {
            $expression = json_decode($expression, true, flags: JSON_THROW_ON_ERROR);
        }

        $groups = $expression['groups'] ?? null;
        if (($expression['logic'] ?? null) !== 'or' || !is_array($groups) || !array_is_list($groups)) {
            throw new InvalidArgumentException('条件表达式需要使用 or 连接 groups 列表。');
        }

        $allowedLogic = count($groups) > 1 ? ['and'] : ['and', 'or'];
        foreach ($groups as $groupIndex => $group) {
            $rules = $group['rules'] ?? null;
            if (!in_array($group['logic'] ?? null, $allowedLogic, true) || !is_array($rules) || !array_is_list($rules)) {
                throw new InvalidArgumentException("条件组 {$groupIndex} 需要有效的逻辑和 rules 列表。");
            }

            foreach ($rules as $ruleIndex => $rule) {
                $item = $rule['item'] ?? null;
                $operator = $rule['operator'] ?? null;
                $subItem = $rule['subItem'] ?? null;

                if (!is_string($item) || $item === '' || ($subItem !== null && !is_string($subItem))) {
                    throw new InvalidArgumentException("条件组 {$groupIndex} 的第 {$ruleIndex} 条规则需要有效的查询项。");
                }

                if (!is_string($operator) || !isset(self::OPERATORS[$operator])) {
                    throw new InvalidArgumentException("条件组 {$groupIndex} 的第 {$ruleIndex} 条规则使用了未知的操作符。");
                }
            }
        }

        return $expression;
    }
}
