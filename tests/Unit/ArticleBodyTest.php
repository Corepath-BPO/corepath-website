<?php

use App\Support\ArticleBody;

/**
 * A body of six or more blocks is long enough to break; anything shorter is
 * returned whole.
 */
function articleHtml(int $paragraphs, int $words = 12): string
{
    $sentence = trim(str_repeat('word ', $words));

    return implode('', array_map(
        fn (int $index): string => "<p>Paragraph {$index}. {$sentence}</p>",
        range(1, $paragraphs),
    ));
}

test('a short article is returned whole with nothing to insert', function () {
    $html = articleHtml(4);

    expect(ArticleBody::split($html))->toBe(['before' => $html, 'after' => '']);
});

test('an empty body splits into two empty halves', function () {
    expect(ArticleBody::split(null))->toBe(['before' => '', 'after' => ''])
        ->and(ArticleBody::split('   '))->toBe(['before' => '', 'after' => '']);
});

test('a long article breaks between two blocks and loses nothing', function () {
    $html = articleHtml(10);

    $split = ArticleBody::split($html);

    expect($split['after'])->not->toBe('')
        // Every block survives, and none is cut in half.
        ->and($split['before'].$split['after'])->toBe($html)
        ->and(substr_count($split['before'], '<p>'))->toBe(substr_count($split['before'], '</p>'))
        ->and(substr_count($split['after'], '<p>'))->toBe(substr_count($split['after'], '</p>'));
});

test('the break keeps two blocks at each end of the article', function () {
    $html = articleHtml(8);

    $split = ArticleBody::split($html);

    expect(substr_count($split['before'], '<p>'))->toBeGreaterThanOrEqual(2)
        ->and(substr_count($split['after'], '<p>'))->toBeGreaterThanOrEqual(2);
});

/**
 * The break follows how much has been read, not how many blocks have gone by,
 * so one very long opening section pushes the break earlier in the list.
 */
test('the break follows the halfway point of the text, not of the blocks', function () {
    $long = '<p>'.trim(str_repeat('word ', 400)).'</p>';
    $html = $long.articleHtml(7, 5);

    $split = ArticleBody::split($html);

    // The opening block alone is past halfway, so the break lands at the
    // earliest position the edge rule allows rather than in the middle.
    expect(substr_count($split['before'], '<p>'))->toBe(2);
});

test('a block that is not a paragraph is never split open', function () {
    $html = articleHtml(3)
        .'<ul><li>One</li><li>Two</li><li>Three</li></ul>'
        .'<blockquote><p>Quoted.</p></blockquote>'
        .articleHtml(3);

    $split = ArticleBody::split($html);

    foreach (['<ul>' => '</ul>', '<blockquote>' => '</blockquote>'] as $open => $close) {
        $half = str_contains($split['before'], $open) ? 'before' : 'after';

        expect($split[$half])->toContain($open)->toContain($close);
    }
});

test('unicode in the body survives the split', function () {
    $html = articleHtml(4).'<p>Résumé — “quoted” · Oroquieta</p>'.articleHtml(4);

    $split = ArticleBody::split($html);

    expect($split['before'].$split['after'])->toContain('Résumé — “quoted” · Oroquieta');
});
