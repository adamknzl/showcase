<?php

namespace IPP\Student\SolObjects;

class SolInstance
{
    private string $className;
    private mixed $value;
    
    public function __construct(string $className, mixed $value)
    {
        $this->className = $className;
        $this->value = $value;
    }
    
    public function getClassName(): string
    {
        return $this->className;
    }
    
    public function getValue(): mixed
    {
        return $this->value;
    }
    
    public function __toString(): string
    {
        return $this->className . "(" . (string)$this->value . ")";
    }
}