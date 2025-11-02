<?php

namespace IPP\Student\SolObjects;

class SolExpression
{
    private string $value;

    public function __construct(string $value)
    {
        $this->value = $value;
    }

    public function getValue() : string
    {
        return $this->value;
    }
}