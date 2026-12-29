<?php

namespace Modules\Knowledge\Services;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

final class DraftMarkdown
{
    public function html(string $text): string
    {
        $env = new Environment([
            'html_input' => 'escape', 'allow_unsafe_links' => false, 'max_nesting_level' => 30,
        ]);
        $env->addExtension(new CommonMarkCoreExtension());
        $env->addExtension(new TableExtension());
        // Only display link labels and image alt text until source permissions are integrated.
        $plain = new class implements NodeRendererInterface {
            public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
            {
                return $childRenderer->renderNodes($node->children());
            }
        };
        $env->addRenderer(Link::class, $plain, 100);
        $env->addRenderer(Image::class, $plain, 100);
        return (string) (new MarkdownConverter($env))->convert($text);
    }
}
