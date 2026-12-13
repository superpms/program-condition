<?php

namespace pms\program\condition;

use InvalidArgumentException;

/** 直接计算模式：按计算数据、计算符、计算值得出条件是否成立。 */
final class ConditionCompute
{
    /**
     * 单条计算。
     *
     * @param mixed $data 计算数据
     * @param string $operator 表达式操作符
     * @param mixed $value 计算值，无值操作符传 null
     * @return bool
     */
    public static function compare(mixed $data, string $operator, mixed $value = null): bool
    {
        return match ($operator) {
            '=' => self::order($data, $value, $operator) === 0,
            '!=' => self::order($data, $value, $operator) !== 0,
            '>' => self::order($data, $value, $operator) > 0,
            '>=' => self::order($data, $value, $operator) >= 0,
            '<' => self::order($data, $value, $operator) < 0,
            '<=' => self::order($data, $value, $operator) <= 0,
            'contains' => self::contains($data, self::list($value, $operator)),
            'not-contains' => !self::contains($data, self::list($value, $operator)),
            'contains-all' => self::containsAll($data, self::list($value, $operator)),
            'text-contains' => str_contains(self::text($data, $operator), self::text($value, $operator)),
            'text-not-contains' => !str_contains(self::text($data, $operator), self::text($value, $operator)),
            'between' => self::between($data, $value),
            'is-empty' => $data === null || $data === '' || $data === [],
            'is-not-empty' => !($data === null || $data === '' || $data === []),
            'is-null' => $data === null,
            'is-not-null' => $data !== null,
            default => throw new InvalidArgumentException("未知的操作符：{$operator}"),
        };
    }

    /**
     * 整组计算：规则左值取 $data 中 item 与 subItem 以点拼接的路径，右值取 value。
     *
     * @param array|string $expression super-condition 表达式
     * @param array $data 计算数据
     * @return bool 无条件组时为 true
     * @throws \JsonException
     */
    public static function evaluate(array|string $expression, array $data): bool
    {
        $groups = ConditionExpression::validate($expression)['groups'];
        if ($groups === []) {
            return true;
        }
        foreach ($groups as $group) {
            if (self::group($group, $data)) {
                return true;
            }
        }
        return false;
    }

    private static function group(array $group, array $data): bool
    {
        $or = $group['logic'] === 'or';
        foreach ($group['rules'] as $rule) {
            $path = $rule['item'] . (isset($rule['subItem']) ? '.' . $rule['subItem'] : '');
            $matched = self::compare(self::path($data, $path), $rule['operator'], $rule['value'] ?? null);
            if ($or && $matched) {
                return true;
            }
            if (!$or && !$matched) {
                return false;
            }
        }
        return !$or;
    }

    private static function path(array $data, string $path): mixed
    {
        $current = $data;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }
        return $current;
    }

    private static function order(mixed $data, mixed $value, string $operator): int
    {
        if ((is_int($data) || is_float($data)) && (is_int($value) || is_float($value))) {
            return $data <=> $value;
        }
        if (is_string($data) && is_string($value)) {
            return strcmp($data, $value) <=> 0;
        }
        if (($operator === '=' || $operator === '!=') && (is_scalar($data) || $data === null) && (is_scalar($value) || $value === null)) {
            return $data === $value ? 0 : 1;
        }
        throw new InvalidArgumentException("操作符 {$operator} 需要同为数值、同为字符串的计算数据与计算值。");
    }

    private static function list(mixed $value, string $operator): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new InvalidArgumentException("操作符 {$operator} 的计算值须为数组。");
        }
        return $value;
    }

    private static function text(mixed $value, string $operator): string
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException("操作符 {$operator} 需要字符串。");
        }
        return $value;
    }

    private static function contains(mixed $data, array $value): bool
    {
        if (is_array($data)) {
            foreach ($data as $item) {
                if (in_array($item, $value, true)) {
                    return true;
                }
            }
            return false;
        }
        return in_array($data, $value, true);
    }

    private static function containsAll(mixed $data, array $value): bool
    {
        if (!is_array($data)) {
            throw new InvalidArgumentException('操作符 contains-all 的计算数据须为数组。');
        }
        foreach ($value as $item) {
            if (!in_array($item, $data, true)) {
                return false;
            }
        }
        return true;
    }

    private static function between(mixed $data, mixed $value): bool
    {
        if (!is_array($value) || !array_key_exists('start', $value) || !array_key_exists('end', $value)) {
            throw new InvalidArgumentException('操作符 between 的计算值须为 {start, end}。');
        }
        return self::order($data, $value['start'], 'between') >= 0 && self::order($data, $value['end'], 'between') <= 0;
    }
}
