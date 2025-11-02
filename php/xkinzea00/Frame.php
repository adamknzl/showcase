<?php

namespace IPP\Student;

use IPP\Core\Exception\InternalErrorException;

class Frame
{
    private ?Frame $parentFrame;
    
    /** @var array<string, mixed> */
    private array $locVars;

    /** @param array<string, mixed> $locVars */
    public function __construct(?Frame $parentFrame, array $locVars)
    {
        $this->parentFrame = $parentFrame;
        $this->locVars = $locVars;        
    }

    public function getParentFrame() : Frame
    {
        return $this->parentFrame;    
    }

    /** @return array<string, mixed> */
    public function getLocVars() : array
    {
        return $this->locVars;
    }

    public function getVariable(string $name) : mixed
    {
        if(array_key_exists($name, $this->locVars))
        {
            return $this->locVars[$name];
        }
        elseif($this->parentFrame !== null)
        {
            return $this->parentFrame->getVariable($name);
        }
        else
        {
            throw new InternalErrorException("Variable `$name` not found.");
        }
    }

    public function defineVariable(string $name, mixed $value) : void
    {
        if(array_key_exists($name, $this->locVars))
        {
            throw new InternalErrorException("This variable already exists in the current frame.");
        }

        $this->locVars[$name] = $value;
    }

    public function setVariable(string $name, mixed $value) : void
    {
        if(array_key_exists($name, $this->locVars))
        {
            $this->locVars[$name] = $value;
        }
        elseif($this->parentFrame !== null)
        {
            $this->parentFrame->setVariable($name, $value);
        }
        else
        {
            throw new InternalErrorException("Variable `$name` not found to be set.");
        }
    }

    public function hasVariable(string $name): bool
    {
        if (array_key_exists($name, $this->locVars)) {
            return true;
        } elseif ($this->parentFrame !== null) {
            return $this->parentFrame->hasVariable($name);
        } else {
            return false;
        }
    }
}