<?php
/** Offline contract test based on the real SyndaMorph production adapter signature. */
declare(strict_types=1);
define('ABSPATH',__DIR__);
class WP_Error {
    public function __construct(private string $code,private string $message='',private array $data=[]) {}
    public function get_error_code(): string{return $this->code;}
    public function get_error_data(): array{return $this->data;}
}
function is_wp_error($value): bool{return $value instanceof WP_Error;}
function sanitize_text_field($value): string{return strip_tags($value);}
require dirname(__DIR__) . '/includes/production-generation-adapter.php';
function check(bool $ok,string $label): void {
    if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}
}
$payload=smpc_generation_payload('anthropic','claude-haiku-5-5','System prompt','Agent context',16384,false,
    array(array('media_type'=>'image/png','data'=>base64_encode('image evidence'))),'Reusable prefix');
check(is_array($payload),'accept production-shaped call');
check($payload['maxTokens']===16384 && count($payload['images'])===1,'preserves cap and images');
check($payload['cachePrefix']==='Reusable prefix','preserves caching prefix');
check(smpc_generation_payload('anthropic','','a','b',10,true)['stream']===true,'streaming is passed to SSE transport');
check(is_wp_error(smpc_generation_payload('anthropic','','a','b',10,false,array(array('media_type'=>'image/gif','data'=>'YWJj')))),'bad image rejected');
$ok=smpc_generation_result(array('text'=>'Agent JSON','model'=>'claude-haiku-5-5','stopReason'=>'end_turn',
    'usage'=>array('inputTokens'=>100,'outputTokens'=>10,'cacheReadTokens'=>20,'cacheWriteTokens'=>4)));
check($ok['text']==='Agent JSON' && $ok['metering']==='provider_reported','accept completed result');
check($ok['usage']['cacheWriteTokens']===4,'preserve cache usage');
$failed=smpc_generation_result(array('text'=>'partial','stopReason'=>'max_tokens','error'=>'generation_token_limit',
    'usage'=>array('inputTokens'=>100,'outputTokens'=>2048)));
check(is_wp_error($failed)&&$failed->get_error_code()==='sm_generation_token_limit','stop reason mapped');
check($failed->get_error_data()['usage']['outputTokens']===2048,'failed request usage preserved');
echo "production generation adapter fixture PASS\n";
