<?php

namespace IPP\Student\SolObjects;

class SolObject
{
    private SolClass $class;

    public function __construct(SolClass $class)
    {
        $this->class = $class;
    }

    public function getClass() : SolClass
    {
        return $this->class;
    }
}