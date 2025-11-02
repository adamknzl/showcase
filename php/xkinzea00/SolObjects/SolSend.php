<?php

namespace IPP\Student\SolObjects;

class SolSend extends SolExpression
{
    private string $selector;
    
    /** @var SolExpression[] */
    private array $args;
    
    private SolExpression $receiver;

    /**
     * @param SolExpression[] $args
     */
    public function __construct(string $selector, array $args, SolExpression $receiver)
    {
        $this->selector = $selector;
        $this->args = $args;
        $this->receiver = $receiver;
    }

    public function getSelector(): string
    {
        return $this->selector;
    }

    public function getReceiver(): SolExpression
    {
        return $this->receiver;
    }

    /**
     * @return SolExpression[]
     */
    public function getArgs(): array
    {
        return $this->args;
    }
}