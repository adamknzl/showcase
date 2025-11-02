<?php

namespace IPP\Student;

use IPP\Core\AbstractInterpreter;
use IPP\Core\Exception\InternalErrorException;
use IPP\Student\XmlParser;
use IPP\Student\SolObjects\SolClass;
use IPP\Student\SolObjects\SolBlock;
use IPP\Student\SolObjects\SolExpression;
use IPP\Student\SolObjects\SolLiteral;
use IPP\Student\SolObjects\SolSend;
use IPP\Student\SolObjects\SolVariable;
use IPP\Student\SolObjects\SolInstance;
use IPP\Student\Frame;

class Interpreter extends AbstractInterpreter
{
    private XmlParser $parser;
    
    /** @var array<string, SolClass> */
    private array $classes = [];

    public function execute(): int
    {
        // Accessing source XML file
        $dom = $this->source->getDOMDocument();

        // Constructing parser for XML file
        $this->parser = new XmlParser($dom);
        $this->parser->parse();

        $this->classes = $this->parser->getClasses();


        foreach($this->classes as $classItem)
        {
            $this->interpretClass($classItem);
        }

        // Look for the "Main" class
        $mainClass = $this->classes["Main"] ?? null;
        if ($mainClass === null) {
            $this->stderr->writeString("No Main class found.");
            exit(42);
        }

        // Look for the "run" method inside the Main class
        $runBlock = $mainClass->findMethod("run");
        if ($runBlock === null) {
            $this->stderr->writeString("No run method found.");
            exit(42);
        }

        return 0;
    }

    private function dumpFrame(Frame $frame, string $indent = '') : void
    {

        foreach ($frame->getLocVars() as $name => $value)
        {
            if ($value instanceof SolInstance)
            {
                $valueStr = "Instance of {$value->getClassName()} with value {$value->getValue()}";
            }
            elseif (is_object($value))
            {
                $valueStr = "Object of class " . get_class($value);
            }
            else
            {
                $valueStr = (string)$value;
            }

        }
    }

    /**
     * Checks whether a certain class inherits from a different class.
     * @param string $className Inheritor candidate
     * @param string $parentClassName Parent class candidate
     * @return bool Signaling success/failure
     */
    private function inheritanceHandler(string $className, string $parentClassName) : bool
    {
        if($className === $parentClassName) // The same class
        {
            return true;
        }

        $currentClassName = $className;
        $visitedClasses = []; // Used for checking circular inheritance

        while ($currentClassName && !isset($visited[$currentClassName])) {
            $visited[$currentClassName] = true;

            $classDef = $this->classes[$currentClassName] ?? null;
            if (!$classDef instanceof SolClass) {
                return false;
            }

            $parentName = $classDef->getParentName();

            if ($parentName === $parentClassName) {
                return true;
            }

            $currentClassName = $parentName;
        }

        return false;
    }

    public function interpretClass(SolClass $class) : void
    {
        $className = $class->getName();
        $parentName = $class->getParentName();
        $methods = $class->getMethods();
        

        $frame = new Frame(null, []);

        foreach($methods as $method)
        {
            $this->interpretBlock($method, $frame);
        }
    }

    public function interpretBlock(SolBlock $block, Frame $parentFrame) : mixed
    {
        $locVars = [];
        $varNames = [];
        $resultValue = null;

        
        $frame = new Frame($parentFrame, $locVars);

        $params = $block->getParams();
        
        // Processing parameters
        foreach($params as $index => $param)
        {
            $frame->defineVariable($param, null);
        }

        foreach($block->getAssigns() as $assign)
        {
            $varName = $assign->getVariable()->getName();
            
            if(!in_array($varName, $varNames))
            {
                $varNames[] = $varName;
            }
        }

        foreach($varNames as $varName)
        {
            $frame->defineVariable($varName, null);
        }

        $assigns = $block->getAssigns();
        
        // Processing assignments
        foreach($assigns as $index => $assign)
        {
            $var = $assign->getVariable();
            $varName = $var->getName();
            $expr = $assign->getExpression();


            $value = $this->interpretExpression($expr, $frame);

            $frame->setVariable($var->getName(), $value);
            $resultValue = $value;

            $value = $frame->getVariable($var->getName());
            $valueStr = ($value instanceof SolInstance) ? $value->getValue() : 
            (is_object($value) ? get_class($value) . " object" : (string)$value);

        }


        $this->dumpFrame($frame, '  ');

        return $resultValue;
    }

    public function interpretExpression(SolExpression $expression, Frame $frame) : mixed
    {

        if($expression instanceof SolBlock)
        {
            return $expression;
        }
        elseif($expression instanceof SolLiteral)
        {
            $literalValue = $expression->getLiteralValue();
            $literalType = $expression->getType();

            switch ($literalType)
            {
                case 'Integer':
                    return (int)$literalValue;

                case 'String':
                    return (string)$literalValue;

                case 'class':
                    return (string)$literalValue;

                case 'True':
                    return true;

                case 'False':
                    return false;

                default:
                    return $literalValue;
            }
        }
        elseif($expression instanceof SolSend)
        {
            return $this->evaluateSend($expression, $frame);
        }
        elseif($expression instanceof SolVariable)
        {
            $varName = $expression->getName();
            
            if (!$frame->hasVariable($varName))
            {
                 throw new InternalErrorException("Variable `$varName` not found during expression evaluation.");
            }
            
            $value = $frame->getVariable($varName);
            
            return $value;
        }

        return 0;
    }

    public function evaluateSend(SolSend $send, Frame $frame) : mixed
    {

        $receiver = $send->getReceiver();
        $receiverValue = $this->interpretExpression($receiver, $frame);
        $selector = $send->getSelector();

        $args = [];

        foreach($send->getArgs() as $arg)
        {
            $args[] = $this->interpretExpression($arg, $frame);
        }


        // Processing possible messages
        
        // Constructor `from:`
        if($selector === "from:")
        {
            $className = $receiverValue;
            if (empty($args))
            {
                throw new InternalErrorException("'from:' requires one argument.");
            }
            
            $value = $args[0];
            
            if (!is_string($className))
            {
                throw new InternalErrorException("'from:' message must be sent to a class name (string). Got: " . gettype($className));
            
            }
            
            return new SolInstance($className, $value);
        }
        // Constructor `new`
        elseif($selector === "new")
        {
            $className = $receiverValue;
            if (!is_string($className))
            {
                throw new InternalErrorException("'new' message must be sent to a class name (string). Got: " . gettype($className));
            }

            if ($className === "Nil")
            {
                return null;
            }
            elseif ($className === "True")
            {
                return true;
            }
            elseif ($className === "False")
            {
                return false;
            }

            if(isset($this->classes[$className]))
            {
                return new SolInstance($className, null);
            }
            else
            {
                throw new InternalErrorException("'new' selector received for unknown class '$className'.");
            }
        }
        elseif($selector === "print")
        {
            $valueToPrint = $receiverValue;

            $primitiveValue = ($valueToPrint instanceof SolInstance) ? $valueToPrint->getValue() : $valueToPrint;

            $stringValue = (string)$primitiveValue;

            $this->stdout->writeString($stringValue);

            return $valueToPrint;
        }
        elseif($selector === "read")
        {
            if ($receiverValue !== 'String')
            {
                throw new InternalErrorException("Selector '{$selector}' can only be sent to the String class.");
            }
            if (!empty($args))
            {
                 throw new InternalErrorException("Selector '{$selector}' does not take arguments.");
            }


            $line = $this->input->readString();

            if ($line === null)
            {
                return null;
            }
            else
            {
                $cleanedLine = rtrim($line, "\r\n");
                return $cleanedLine;
            }
        }
        elseif($selector === "asString")
        {
            $valueToConvert = $receiverValue;

            $primitiveValue = ($valueToConvert instanceof SolInstance) ? $valueToConvert->getValue() : $valueToConvert;

            $stringValue = (string)$primitiveValue;


            return $stringValue;
        }
        elseif ($selector === "asInteger")
        {
            $receiverObj = $receiverValue;


            $stringValue = null;
            if (is_string($receiverObj))
            {
                $stringValue = $receiverObj;
            }
            elseif ($receiverObj instanceof SolInstance && $this->inheritanceHandler($receiverObj->getClassName(), 'String'))
            {
                $stringValue = (string)$receiverObj->getValue();
            }
            else
            {
                throw new InternalErrorException("Receiver for '{$selector}' must be a String.");
            }
        }
        elseif($selector === "greaterThan:")
        {
            $leftOperand = $receiverValue;

            if (empty($args))
            {
                throw new InternalErrorException("Selector '{$selector}' requires one argument, but none were evaluated.");
            }
            $rightOperand = $args[0];

            $rightNum = ($rightOperand instanceof SolInstance) ? $rightOperand->getValue() : $rightOperand;

             if (!is_numeric($leftOperand)) {
                  throw new InternalErrorException("Receiver for '{$selector}' must be numeric.");
             }
            if (!is_numeric($rightNum)) {
                throw new InternalErrorException("Argument for '{$selector}' must be numeric.");
            }

            $result = ($leftOperand > $rightNum);

            return $result;
        }
        elseif($selector === "plus:")
        {
            $leftOperand = $receiverValue;
            $rightOperand = $args[0];


            $primitiveValueLeft = ($leftOperand instanceof SolInstance) ? $leftOperand->getValue() : $leftOperand;
            $primitiveValueRight = ($rightOperand instanceof SolInstance) ? $rightOperand->getValue() : $rightOperand;

            if (!is_numeric($primitiveValueLeft) || !is_numeric($primitiveValueRight))
            {
                 throw new InternalErrorException("Operands for '{$selector}' must be numeric. Got: " . gettype($primitiveValueLeft) . " and " . gettype($primitiveValueRight));
            }

            $result = (int)$primitiveValueLeft + (int)$primitiveValueRight;

            return $result;
        }
        elseif($selector === "minus:")
        {
            $leftOperand = $receiverValue;
            if (empty($args))
            {
                throw new InternalErrorException("Arithmetic selector '{$selector}' requires one argument.");
            }
            $rightOperand = $args[0];

            $primitiveValueLeft = ($leftOperand instanceof SolInstance) ? $leftOperand->getValue() : $leftOperand;
            $primitiveValueRight = ($rightOperand instanceof SolInstance) ? $rightOperand->getValue() : $rightOperand;

            if (!is_numeric($primitiveValueLeft) || !is_numeric($primitiveValueRight))
            {
                throw new InternalErrorException("Operands for '{$selector}' must be numeric.");
            }
            
            $result = (int)$primitiveValueLeft - (int)$primitiveValueRight;

            return $result;
        }
        elseif($selector === "multiplyBy:")
        {
            $leftOperand = $receiverValue;
            if (empty($args))
            {
                throw new InternalErrorException("Arithmetic selector '{$selector}' requires one argument.");
            }
            $rightOperand = $args[0];

            $primitiveValueLeft = ($leftOperand instanceof SolInstance) ? $leftOperand->getValue() : $leftOperand;
            $primitiveValueRight = ($rightOperand instanceof SolInstance) ? $rightOperand->getValue() : $rightOperand;

            if (!is_numeric($primitiveValueLeft) || !is_numeric($primitiveValueRight))
            {
                throw new InternalErrorException("Operands for '{$selector}' must be numeric.");
            }
            $result = (int)$primitiveValueLeft * (int)$primitiveValueRight;

            return $result;
        }
        elseif($selector === "divBy:")
        {
            $leftOperand = $receiverValue;
            if (empty($args))
            {
                throw new InternalErrorException("Arithmetic selector '{$selector}' requires one argument.");
            }
            $rightOperand = $args[0];

            $primitiveValueLeft = ($leftOperand instanceof SolInstance) ? $leftOperand->getValue() : $leftOperand;
            $primitiveValueRight = ($rightOperand instanceof SolInstance) ? $rightOperand->getValue() : $rightOperand;

            if (!is_numeric($primitiveValueLeft) || !is_numeric($primitiveValueRight))
            {
                throw new InternalErrorException("Operands for '{$selector}' must be numeric.");
            }

            if ((int)$primitiveValueRight === 0)
            {
                $this->stderr->writeString("Division by zero error.\n");
                exit(53);
            }

            $result = intdiv((int)$primitiveValueLeft, (int)$primitiveValueRight);

            return $result;
        }
        elseif($selector === "equalTo:")
        {
            $leftOperand = $receiverValue;

            if (empty($send->getArgs()))
            {
                throw new InternalErrorException("equalTo: selector requires one argument.");
            }
            $rightOperand = $args[0];


            $primitiveValueLeft = ($leftOperand instanceof SolInstance) ? $leftOperand->getValue() : $leftOperand;
            $primitiveValueRight = ($rightOperand instanceof SolInstance) ? $rightOperand->getValue() : $rightOperand;

            $result = ($primitiveValueLeft == $primitiveValueRight);

            return $result;
        }
        elseif ($selector === "identicalTo:") {
            $leftOperand = $receiverValue;
            if(empty($args))
            {
                throw new InternalErrorException("Selector '{$selector}' requires one argument.");
            }
            $rightOperand = $args[0];

            $result = ($leftOperand === $rightOperand);
            return $result;
        }
        elseif ($selector === "timesRepeat:") {
            $repeatCountObj = $receiverValue;
            if (empty($args)) {
                 throw new InternalErrorException("Selector '{$selector}' requires one block argument.");
            }
            $blockToRepeat = $args[0];

            $repeatCount = null;
            if (is_int($repeatCountObj)) {
                $repeatCount = $repeatCountObj;
            } elseif ($repeatCountObj instanceof SolInstance && $this->inheritanceHandler($repeatCountObj->getClassName(), 'Integer')) {
                $repeatCount = (int)$repeatCountObj->getValue();
            } else {
                 throw new InternalErrorException("Receiver for '{$selector}' must be an Integer.");
            }

             if (!($blockToRepeat instanceof SolBlock)) {
                 throw new InternalErrorException("Argument for '{$selector}' must be a Block.");
             }

             if ($blockToRepeat->getArity() !== 1) {
                  throw new InternalErrorException("Block for '{$selector}' must have arity 1 (accepting the index). Got arity: " . $blockToRepeat->getArity()); //
             }

            $lastBlockResult = null;
            for ($i = 1; $i <= $repeatCount; $i++) {

                $blockFrame = new Frame($frame, []);
                $blockParams = $blockToRepeat->getParams();
                $paramName = $blockParams[0];
                 $blockFrame->defineVariable($paramName, $i);

                $lastBlockResult = $this->interpretBlock($blockToRepeat, $blockFrame);

            }


            return $repeatCountObj;
        }
        elseif($selector === "ifTrue:ifFalse:")
        {
            $condition = $receiverValue;


            if ($condition instanceof SolInstance)
            {
                $condition = (bool)$condition->getValue();
            }
            else
            {
                $condition = (bool)$condition;
            }

            if (count($args) < 2)
            {
                throw new InternalErrorException("ifTrue:ifFalse: requires two block arguments.");
            }
            $trueBlock = $args[0];
            $falseBlock = $args[1];

            if (!($trueBlock instanceof SolBlock))
            {
                throw new InternalErrorException("First argument to ifTrue:ifFalse: must be a block. Got: " . get_class($trueBlock));
            }
            
            if (!($falseBlock instanceof SolBlock))
            {
                throw new InternalErrorException("Second argument to ifTrue:ifFalse: must be a block. Got: " . get_class($falseBlock));
            }

            if ($condition)
            {
                return $this->interpretBlock($trueBlock, $frame);
            }
            else
            {
                return $this->interpretBlock($falseBlock, $frame);
            }
        }
        elseif($selector === "isString")
        {
            $isStringResult = false;

            $value = $receiverValue;

            $result = false;

            if(is_string($value))
            {
                $isStringResult = true;
            }
            elseif($value instanceof SolInstance)
            {
                $instanceClassName = $value->getClassName();
                if ($this->inheritanceHandler($instanceClassName, 'String')) {
                    $isStringResult = true;
                }
            }

            return $isStringResult;
        }
        elseif ($selector === "isBlock")
        {
            $valueToCheck = $receiverValue;
            $isBlockResult = ($valueToCheck instanceof SolBlock);

            return $isBlockResult;
        }
        elseif($selector === "isNil")
        {
            $valueToCheck = $receiverValue;
            $isNilResult = is_null($valueToCheck);

            return $isNilResult;
        }
        elseif ($selector === "concatenateWith:")
        {
            $leftOperand = $receiverValue;
            
            if (empty($args))
            {
                throw new InternalErrorException("Selector '{$selector}' requires one argument.");
            }
            $rightOperand = $args[0];


            // Checking whether both operands are strings - regardless 
            // of whether they are a String instance or Literal
            $leftIsString = false;
            if(is_string($leftOperand))
            {
                $leftIsString = true;
            }
            elseif($leftOperand instanceof SolInstance && $this->inheritanceHandler($leftOperand->getClassName(), 'String'))
            {
                $leftIsString = true;
            }

            $rightIsString = false;
            if (is_string($rightOperand))
            {
                $rightIsString = true;
            }
            elseif ($rightOperand instanceof SolInstance && $this->inheritanceHandler($rightOperand->getClassName(), 'String'))
            {
                $rightIsString = true;
            }

            if ($leftIsString && $rightIsString)
            {
                $primitiveValueLeft = ($leftOperand instanceof SolInstance) ? $leftOperand->getValue() : $leftOperand;
                $primitiveValueRight = ($rightOperand instanceof SolInstance) ? $rightOperand->getValue() : $rightOperand;

                $leftString = is_null($primitiveValueLeft) ? "" : (string)$primitiveValueLeft;
                $rightString = is_null($primitiveValueRight) ? "" : (string)$primitiveValueRight;

                // Final concatenation
                $resultString = $leftString . $rightString;

                return $resultString;
            }
            else
            {
                return null;
            }
        }
        elseif ($selector === "startsWith:endsBefore:")
        {
            $receiverObj = $receiverValue;
            if (count($args) < 2)
            { 
                throw new InternalErrorException("Selector '{$selector}' requires two arguments.");
            }
            $startArg = $args[0];
            $endArg = $args[1];

            $theString = null;
            if(is_string($receiverObj))
            {
                $theString = $receiverObj;
            }
            elseif ($receiverObj instanceof SolInstance && $this->inheritanceHandler($receiverObj->getClassName(), 'String'))
            {
                $theString = (string)$receiverObj->getValue();
            }
            else
            {
                throw new InternalErrorException("Receiver for '{$selector}' must be a String.");
            }

            $startIndexSol = null;
            if(is_int($startArg))
            {
                $startIndexSol = $startArg;
            }
            elseif($startArg instanceof SolInstance && $this->inheritanceHandler($startArg->getClassName(), 'Integer'))
            {
                $startIndexSol = (int)$startArg->getValue();
            }
            else 
            { 
                throw new InternalErrorException("First argument (startIndex) for '{$selector}' must be an Integer."); 
            }

            $endIndexSol = null;
            if (is_int($endArg))
            {
                $endIndexSol = $endArg;
            }
            elseif ($endArg instanceof SolInstance && $this->inheritanceHandler($endArg->getClassName(), 'Integer'))
            {
                $endIndexSol = (int)$endArg->getValue();
            }
            else
            {
                throw new InternalErrorException("Second argument (endIndex) for '{$selector}' must be an Integer.");
            }


            $stringLen = mb_strlen($theString, 'UTF-8');

            if ($startIndexSol < 1) 
            {
                return null;
            }

            $length = $endIndexSol - $startIndexSol;

            $substring = "";

            if ($startIndexSol - 1 >= $stringLen || $length <= 0) {
            } else {
                $substring = mb_substr($theString, $startIndexSol - 1, $length, 'UTF-8');
            }


            return $substring;
        }
        elseif ($selector === "not")
        {
            $operand = $receiverValue;

            if (!is_bool($operand)) {
                throw new InternalErrorException("Operand for 'not' must be a Boolean.");
            }

            $result = !$operand;

            return $result;
        }
        elseif ($selector === "and:")
        {
            $leftOperand = $receiverValue;

            if (empty($args)) {
                throw new InternalErrorException("Selector '{$selector}' requires one block argument.");
            }
            
            $rightOperandBlock = $args[0];

            if (!is_bool($leftOperand)) {
                throw new InternalErrorException("Receiver for 'and:' must be a Boolean.");
            }
            if (!($rightOperandBlock instanceof SolBlock)) {
                throw new InternalErrorException("Argument for 'and:' must be a Block.");
            }


            if ($leftOperand === false)
            {
                return false;
            }
            else
            {
                $rightOperandResult = $this->interpretBlock($rightOperandBlock, $frame);

                return $rightOperandResult;
            }
        }
        elseif ($selector === "or:")
        {
            $leftOperand = $receiverValue;
            if (empty($args))
            {
                throw new InternalErrorException("Selector '{$selector}' requires one block argument.");
            }
            $rightOperandBlock = $args[0];

            if (!is_bool($leftOperand))
            {
                throw new InternalErrorException("Receiver for 'or:' must be a Boolean.");
            }
            if (!($rightOperandBlock instanceof SolBlock))
            {
                throw new InternalErrorException("Argument for 'or:' must be a Block.");
            }

            if ($leftOperand === true)
            {
                return true;
            }
            else
            {
                $rightOperandResult = $this->interpretBlock($rightOperandBlock, $frame);

                return $rightOperandResult;
            }
        }

        return 0;
    }
}