<?php

declare(strict_types=1);

function renderComment(array $comment): string
{
    $author = htmlspecialchars($comment['author'], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    $body = htmlspecialchars($comment['body'], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');

    return '<article class="comment">'
        . '<h4 title="' . $author . '">' . $author . '</h4>'
        . '<p>' . nl2br($body) . '</p>'
        . '</article>';
}
