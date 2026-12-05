<?php

namespace pms\program\condition;

use think\db\BaseQuery;

/** 条件回调为目标表生成的查询谓词。 */
class ConditionQuery
{
    /**
     * @param string $field 目标表字段。
     * @param string $expression ThinkORM where 操作符，例如 =、<>、IN、LIKE、NULL。
     * @param mixed $value 匹配值，无需取值的操作符可省略。
     */
    public function __construct(
        private readonly string $field,
        private readonly string $expression,
        private readonly mixed $value = null,
    ) {
    }

    /** 将此谓词按所在组的逻辑应用到 ThinkORM 查询。 */
    public function apply(BaseQuery $query, bool $or = false): void
    {
        $expression = $this->expression === '!=' ? '<>' : $this->expression;
        if ($or) {
            $query->whereOr($this->field, $expression, $this->value);
        } else {
            $query->where($this->field, $expression, $this->value);
        }
    }
}
