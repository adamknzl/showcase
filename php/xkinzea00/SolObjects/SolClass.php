<?php

namespace IPP\Student\SolObjects;

class SolClass
{
    private string $name;
    
    private string $parentName;
    
    /** @var array<string, SolBlock> */
    private array $methods = [];

    /**
     * @param array<string, SolBlock> $methods
     */
    public function __construct(string $name, string $parentName, array $methods)
    {
        $this->name = $name;
        $this->parentName = $parentName;
        $this->methods = $methods;
    }

    public function getName() : string
    {
        return $this->name;
    }

    public function getParentName() : string
    {
        return $this->parentName;
    }

    /** @return array<string, SolBlock> */
    public function getMethods() : array
    {
        return $this->methods;
    }

    public function findMethod(string $selector) : ?SolBlock
    {
        return $this->methods[$selector] ?? null;
    }
}