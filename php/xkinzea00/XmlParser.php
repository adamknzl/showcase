<?php

namespace IPP\Student;

use DOMDocument;
use DOMElement;
use IPP\Core\Exception\XMLException;
use IPP\Student\SolObjects\SolClass;
use IPP\Student\SolObjects\SolBlock;
use IPP\Student\SolObjects\SolVariable;
use IPP\Student\SolObjects\SolAssign;
use IPP\Student\SolObjects\SolExpression;
use IPP\Student\SolObjects\SolLiteral;
use IPP\Student\SolObjects\SolSend;

class XmlParser
{
    private DOMDocument $source;
    private bool $debugMode = false;

    /** @var array<string, SolClass> */
    private array $parsedClasses = [];

    public function __construct(DOMDocument $source)
    {
        $this->source = $source;
    }

    private function debug(string $message) : void
    {
        if ($this->debugMode) {
            echo $message;
        }
    }

    public function parse() : void
    {
        $this->checkStart();
        
        foreach($this->source->getElementsByTagName("class") as $classEl)
        {
            $classObject = $this->parseClass($classEl);
            $this->parsedClasses[$classObject->getName()] = $classObject;
        }
    }

    public function getClass(string $className) : ?SolClass
    {
        return $this->parsedClasses[$className] ?? null;
    }

    /** @return array<string, SolClass> */
    public function getClasses(): array
    {
        return $this->parsedClasses;
    }

    // Check if XML tree has mandatory header and starting tag
    private function checkStart() : int
    {   
        $xmlString = $this->source->saveXML();

        if ($xmlString === false) {
            throw new XMLException("Failed to save XML string.");
        }
        
        $lines = preg_split('/\R/', $xmlString);
        $firstLine = $lines[0] ?? '';

        $header = '<?xml version="1.0" encoding="UTF-8"?>';

        if (trim($firstLine) !== $header)
        {
            throw new XMLException("Missing or incorrect XML header.");
        }

        // Check if XML tree begins with the correct <program> tag
        $xmlRoot = $this->source->documentElement;
        if ($xmlRoot === null) {
            throw new XMLException("XML document is empty or malformed. Root element is missing.");
        }
        
        $xmlLanguageAttrVal = $xmlRoot->getAttribute("language");

        if($xmlRoot->nodeName !== "program")
        {
            throw new XMLException("Root element must be <program>.");
        }
        else
        {
            if($xmlLanguageAttrVal !== "SOL25")
            {
                throw new XMLException("<program> element must contain attribute 'language' with value 'SOL25'.");
            }
        }

        return 0;
    }

    public function parseClass(DOMElement $classEl) : SolClass
    {
        $name = $classEl->getAttribute("name");
        $parentName = $classEl->getAttribute("parent");

        $this->debug("Parsing class: $name (parent: $parentName)\n");

        $methods = [];

        // Creating an associative array of a method selector with its block
        foreach($classEl->childNodes as $methodNode)
        {
            if($methodNode instanceof DOMElement && $methodNode->tagName === "method")
            {
                $selector = $methodNode->getAttribute("selector");

                $this->debug("  Parsing method `$selector`\n");

                $block = $this->parseBlock($methodNode);

                $methods[$selector] = $block;
            }
        }

        $solClass = new SolClass($name, $parentName, $methods);
        $this->debug("Finished parsing class `" . $solClass->getName() . "`\n\n");

        return $solClass;
    }

    public function parseBlock(DOMElement $methodEl) : SolBlock
    {
        $arity = 0;
        $params = [];
        $assigns = [];
        $blockNode = null;

        // Parsing block while differentiating between a parameter-less block and one passed as an expression
        if ($methodEl->tagName === "block")
        {
            $blockNode = $methodEl;
            $this->debug("    Parsing block passed directly (likely from expr).\n");
        }
        else
        {
            $this->debug("    Searching for <block> within <{$methodEl->tagName}>.\n");
            foreach ($methodEl->childNodes as $child)
            {
                if ($child instanceof DOMElement && $child->tagName === "block")
                {
                    $blockNode = $child;
                    break;
                }
            }
        }

        if (!($blockNode instanceof DOMElement))
        {
             throw new XMLException("Could not find or identify <block> tag within element '{$methodEl->tagName}'.");
        }

        $arity = (int)$blockNode->getAttribute("arity");
        $this->debug("    Starting to parse block content with arity $arity\n");

        foreach ($blockNode->childNodes as $blockChild) 
        {
            if($blockChild instanceof DOMElement && $blockChild->tagName === "parameter")
            {
                $params[] = $blockChild->getAttribute("name");
            }

            // Parsing assignments
            if($blockChild instanceof DOMElement && $blockChild->tagName === "assign")
            {
                $order = $blockChild->getAttribute("order");
                $this->debug("      Processing assignment #" . ($order ?: '?') . "\n");

                $assignVar = null;
                $assignExpr = null;

                foreach ($blockChild->childNodes as $assignItem)
                {
                    if($assignItem instanceof DOMElement && $assignItem->tagName === "var")
                    {
                        $varName = $assignItem->getAttribute("name");
                        if (empty($varName))
                        {
                            throw new XMLException("Variable tag found with empty or missing 'name' attribute in assignment.");
                        }
                        $assignVar = new SolVariable($varName);
                        $this->debug("        Found variable: $varName\n");
                    }
                    
                    if($assignItem instanceof DOMElement && $assignItem->tagName === "expr")
                    {
                        $assignExpr = $this->parseExpression($assignItem);
                    }
                }

                if ($assignVar !== null && $assignExpr !== null)
                {
                    $assigns[] = new SolAssign($assignVar, $assignExpr);
                }
                else
                {
                    $this->debug("      WARNING: Malformed assignment #" . ($order ?: '?') . " skipped (missing <var> or <expr> child).\n");
                }
            }
        }

        if (count($params) !== $arity)
        {
            if (!empty($params) || $arity > 0)
            {
                throw new XMLException("Block parameter count (".count($params).") does not match declared arity ($arity).");
            }
        }

        $solBlock = new SolBlock($arity, $assigns, $params);
        $this->debug("    Finished parsing block with " . count($assigns) . " assignments and " . count($params) . " parameters.\n");
        return $solBlock;
    }

    public function parseExpression(DOMElement $exprNode) : SolExpression
    {
        foreach($exprNode->childNodes as $exprItem)
        {
            if($exprItem instanceof DOMElement)
            {
                $this->debug("      Expression is $exprItem->tagName\n");

                switch($exprItem->tagName)
                {
                    case "literal":
                        return $this->parseLiteral($exprItem);
                    
                    case "send":
                        return $this->parseSend($exprItem);

                    case "block":
                        return $this->parseBlock($exprItem);

                    case "var":
                        $sendVarName = $exprItem->getAttribute("name");
                        $this->debug("          Created variable called $sendVarName\n");
                        return new SolVariable($sendVarName);
                    
                    default:
                        throw new XMLException("Undefined item in expression");
                }
            }
        }

        throw new XMLException("Undefined item in expression");
    }

    public function parseLiteral(DOMElement $literalNode) : SolLiteral
    {
        $literalClass = $literalNode->getAttribute("class");
        $literalValue = $literalNode->getAttribute("value");

        $solLiteral = new SolLiteral($literalClass, $literalValue);

        $this->debug("          Created literal of class `$literalClass` and value `" . $literalValue . "`\n");

        return $solLiteral;
    }

    public function parseSend(DOMElement $sendNode) : SolSend
    {
        $sendSelector = $sendNode->getAttribute("selector");
        $this->debug("              Selector is $sendSelector\n");

        $sendArgs = [];
        $sendReceiver = null;

        foreach($sendNode->childNodes as $sendChild)
        {
            if($sendChild instanceof DOMElement && $sendChild->tagName === "arg")
            {
                foreach($sendChild->childNodes as $argChild)
                {
                    if($argChild instanceof DOMElement && $argChild->tagName === "expr")
                    {
                        $sendArgs[] = $this->parseExpression($argChild);
                    }
                }
            }

            if($sendChild instanceof DOMElement && $sendChild->tagName === "expr")
            {   
                $sendReceiver = $this->parseExpression($sendChild);
            }
        }

        return new SolSend($sendSelector, $sendArgs, $sendReceiver);
    }
}