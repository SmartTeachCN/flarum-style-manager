<?php

namespace SmartTeachCN\StyleManager;

use Less_Parser;
use Less_Visitor;
use InvalidArgumentException;

/** Less 5 removed import_callback; inspect the parsed tree before its import visitor runs. */
class RestrictedLessParser extends Less_Parser
{
    public function __construct(private string $fileError, array $options)
    {
        parent::__construct($options);
    }

    public function getCss()
    {
        $visitor = new class($this->fileError) extends Less_Visitor {
            public function __construct(private string $fileError)
            {
                parent::__construct();
            }

            public function visitImport($node, &$visitDeeper)
            {
                throw new InvalidArgumentException($this->fileError);
            }

            public function visitCall($node, &$visitDeeper)
            {
                // Less 5 adds image metadata functions which also read server files.
                $name = strtolower(str_replace('-', '', $node->name));
                if (in_array($name, ['datauri', 'imagesize', 'imagewidth', 'imageheight'], true)) {
                    throw new InvalidArgumentException($this->fileError);
                }
            }
        };
        $visitor->visitArray($this->rules);

        return parent::getCss();
    }
}
