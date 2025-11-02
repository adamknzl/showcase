<?php

namespace IPP\Student\SolObjects;

class SolLiteral extends SolExpression
{
    private string $type;
    private string $value;

    public function __construct(string $type, string $value)
    {
        $this->type = $type;
        $this->value = $value;
    }

    public function getType() : string
    {
        return $this->type;
    }

    public function getLiteralValue() : string
    {
        return $this->value;
    }

    public function __toString() : string
    {
        return $this->type . "(" . $this->value . ")";
    }
}