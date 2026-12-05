<?php

namespace pms\program\condition;

/** 条件项的操作符回调基类。 */
abstract class ConditionModel implements ConditionModelInterface
{
    protected string $name = '';

    /** 返回前端表达式中 item 对应的注册键。 */
    public function getName(): string
    {
        return $this->name;
    }

    /** 等于条件（=）的回调入口。 */
    public function callableEqual(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /** 不等于条件（!=）的回调入口。 */
    public function callableNotEqual(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /** 大于条件（>）的回调入口。 */
    public function callableGreaterThan(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /** 大于等于条件（>=）的回调入口。 */
    public function callableGreaterThanOrEqual(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /** 小于条件（<）的回调入口。 */
    public function callableLessThan(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /** 小于等于条件（<=）的回调入口。 */
    public function callableLessThanOrEqual(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /**
     * 包含条件（contains）的回调入口。
     *
     * @param list<mixed> $value 选择的多个值
     */
    public function callableContains(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /**
     * 不包含条件（not-contains）的回调入口。
     *
     * @param list<mixed> $value 选择的多个值
     */
    public function callableNotContains(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /** 包含全部条件（contains-all）的回调入口。 */
    public function callableContainsAll(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /**
     * 包含文本条件（text-contains）的回调入口。
     *
     * @param string $value 要匹配的文本
     */
    public function callableTextContains(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /**
     * 不包含文本条件（text-not-contains）的回调入口。
     *
     * @param string $value 要排除的文本
     */
    public function callableTextNotContains(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /** 介于条件（between）的回调入口。 */
    public function callableBetween(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /** 为空条件（is-empty）的回调入口。 */
    public function callableIsEmpty(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /** 不为空条件（is-not-empty）的回调入口。 */
    public function callableIsNotEmpty(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /**
     * 是 NULL条件（is-null）的回调入口。
     *
     * @param null $value 无取值参数
     */
    public function callableIsNull(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }

    /**
     * 不是 NULL条件（is-not-null）的回调入口。
     *
     * @param null $value 无取值参数
     */
    public function callableIsNotNull(mixed $value, string $item, ?string $subItem = null): ConditionQuery|null
    {
        return null;
    }
}
