<?php

declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function renderComment(array $comment): string
{
    $author = e($comment['author']);
    $body = e($comment['body']);

    return '<article class="comment">'
        . '<h4 title="' . $author . '">' . $author . '</h4>'
        . '<p>' . nl2br($body) . '</p>'
        . '</article>';
}
