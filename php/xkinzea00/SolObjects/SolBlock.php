<?php

namespace IPP\Student\SolObjects;

class SolBlock extends SolExpression
{
    /** @var int Number of arguments this block expects */
    private int $arity;

    /** @var string[] */
    private array $params;

    /** @var SolAssign[] Assignments inside the block */
    private array $assigns;

    /**
     * @param SolAssign[] $assigns
     * @param string[] $params
     */
    public function __construct(int $arity, array $assigns, array $params)
    {
        $this->arity = $arity;
        $this->assigns = $assigns;
        $this->params = $params;
    }

    public function getArity() : int
    {
        return $this->arity;
    }

    /** @return SolAssign[] */
    public function getAssigns() : array
    {
        return $this->assigns;
    }

    /** @return string[] */
    public function getParams() : array
    {
        return $this->params;
    }
}