<?php

declare(strict_types=1);

namespace Spider\Markdown\Block;

enum BlockType
{
    case Document;
    case BlockQuote;
    case ListBlock;
    case ListItem;
    case Heading;
    case CodeBlock;
    case HtmlBlock;
    case Paragraph;
    case ThematicBreak;
    case Table;
}
