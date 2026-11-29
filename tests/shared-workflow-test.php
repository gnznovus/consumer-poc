<?php
/** Run with: php tests/shared-workflow-test.php (no WordPress or paid API required). */
declare(strict_types=1);
define('ABSPATH', __DIR__);
function add_action($hook, $callback): void {}
function esc_html($value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
require dirname(__DIR__) . '/syndamorph-poc-consumer.php';
function check(bool $ok, string $message): void {
    if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
}
$source='<h1>Hotel Indigo</h1><p>Welcome &amp; enjoy.</p><h2>Rooms</h2>';
$items=smpc_shared_blocks($source);
check(is_array($items) && count($items)===3, 'three blocks parsed');
check($items[1]['text']==='Welcome & enjoy.', 'entities decoded');
check($items===smpc_shared_blocks("<h1>Hotel Indigo</h1>\n<p>Welcome &amp; enjoy.</p><h2>Rooms</h2>"),
    'formatting whitespace is insignificant');
foreach (array(
    '<script>alert(1)</script>',
    '<h1 onclick="alert(1)">Hotel</h1>',
    '<p><b>Nested</b></p>',
    '<h1>Hotel</h1><p>Invented copy</p><iframe src="evil"></iframe>'
) as $bad) {
    check(smpc_shared_blocks($bad)===false, 'reject malformed or unsupported source');
}
$blocks=smpc_shared_compile($items);
check(str_contains($blocks, '<!-- wp:heading {"level":1} -->'), 'native heading');
check(str_contains($blocks, '<!-- wp:paragraph -->'), 'native paragraph');
check(str_contains($blocks, 'Welcome &amp; enjoy.'), 'escaped Gutenberg text');
check(!str_contains($blocks, '<script'), 'no executable output');
check(smpc_shared_blocks('<p>Safe &lt;script&gt; literal</p>')[0]['text']==='Safe <script> literal',
    'encoded literal text is retained without markup execution');
check(str_contains(smpc_shared_compile(smpc_shared_blocks('<p>Safe &lt;script&gt; literal</p>')),
    '&lt;script&gt;'), 'encoded text remains safe');
echo "shared-workflow fixture PASS\n";
