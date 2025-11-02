<?php

namespace IPP\Student\SolObjects;

class SolAssign extends SolExpression
{
    private SolVariable $variable;
    private SolExpression $expression;

    public function __construct(SolVariable $variable, SolExpression $expression)
    {
        $this->variable = $variable;
        $this->expression = $expression;
    }

    public function getVariable() : SolVariable
    {
        return $this->variable;
    }

    public function getExpression() : SolExpression
    {
        return $this->expression;
    }
}