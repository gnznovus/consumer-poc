<?php
/**
 * Cross-repository offline contract replay.
 * Loaded source: the actual SyndaMorph plugin/includes/ai-models.php,
 * plus the migration-branch consumer adapter and its actual HTTP client.
 * Provider calls are fixtures; backend uses an injected mock.
 */
declare(strict_types=1);
define('ABSPATH', __DIR__);
class WP_Error {
    public function __construct(private string $code,private string $message='',private array $data=[]) {}
    public function get_error_code(): string{return $this->code;}
    public function get_error_message(): string{return $this->message;}
    public function get_error_data(): array{return $this->data;}
}
function is_wp_error($value): bool {return $value instanceof WP_Error;}
function add_action($hook,$callback): void {}
function get_option($name,$default=false) {
    return match($name) {
      'smpc_api_url' => getenv('POC_BACKEND_URL'),
      'smpc_api_key' => getenv('POC_CONSUMER_KEY'),
      default => $default
    };
}
function wp_parse_url($url){return parse_url($url);}
function wp_json_encode($value,$flags=0){return json_encode($value,$flags);}
function sanitize_text_field($value): string{return strip_tags($value);}
function wp_generate_uuid4(): string {
    $bytes=random_bytes(16);
    $bytes[6]=chr((ord($bytes[6])&0x0f)|0x40);
    $bytes[8]=chr((ord($bytes[8])&0x3f)|0x80);
    $hex=bin2hex($bytes);
    return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20);
}
function syndamorph_ai_saved_key($provider): string{return 'fixture-only-key';}
function wp_remote_post($url,$args) {
    if($url!=='https://api.anthropic.com/v1/messages')return new WP_Error('unexpected_provider_url');
    $body=json_decode($args['body'],true);
    if(!is_array($body))return new WP_Error('invalid_provider_body');
    $input=$body['messages'][0]['content'][0]['text']??'';
    $limited=$input==='token-limit';
    $raw=[
      'model'=>'claude-haiku-5-5','stop_reason'=>$limited?'max_tokens':'end_turn',
      'content'=>[['type'=>'text','text'=>$limited?'partial':'{"ok":true}']],
      'usage'=>['input_tokens'=>120,'output_tokens'=>$limited?2048:25,
        'cache_read_input_tokens'=>20,'cache_creation_input_tokens'=>8]
    ];
    return ['response'=>['code'=>200],'body'=>json_encode($raw)];
}
function wp_remote_request($url,$args) {
    $headers='';
    foreach($args['headers'] as $key=>$value)$headers.=$key.': '.$value."\r\n";
    $opts=['http'=>[
      'method'=>$args['method'],'header'=>$headers,
      'content'=>$args['body']??'','timeout'=>$args['timeout']??25,
      'ignore_errors'=>true,'follow_location'=>0
    ]];
    $data=@file_get_contents($url,false,stream_context_create($opts));
    if($data===false)return new WP_Error('transport_failed');
    $status=0;
    foreach(($http_response_header??[]) as $line)if(preg_match('~^HTTP/\\S+ (\\d{3})~',$line,$m))$status=(int)$m[1];
    return ['response'=>['code'=>$status],'body'=>$data];
}
function wp_remote_retrieve_response_code($response): int{return (int)($response['response']['code']??0);}
function wp_remote_retrieve_body($response): string{return (string)($response['body']??'');}
function check(bool $ok,string $label): void{
    if(!$ok){fwrite(STDERR,"FAIL: $label\n");exit(1);}
}
$path=(string)getenv('SYNDAMORPH_SOURCE_FILE');
check(is_file($path),'real SyndaMorph source is available');
require_once $path;
require_once dirname(__DIR__).'/syndamorph-poc-consumer.php';

$images=[['media_type'=>'image/png','data'=>base64_encode('fixture evidence')]];
$system='System contract';$input='Content';$prefix='Cached system instructions';
$legacy=syndamorph_models_generate('anthropic','claude-haiku-5-5',$system,$input,16384,
    false,null,$images,$prefix);
$migrated=smpc_models_generate_compatible('anthropic','claude-haiku-5-5',$system,$input,16384,
    false,null,$images,$prefix);
check(!is_wp_error($legacy)&&!is_wp_error($migrated),'both transports complete');
check($legacy['text']===$migrated['text'],'generated text parity');
check($legacy['model']===$migrated['model'],'model parity');
check($legacy['usage']===$migrated['usage'],'provider usage including cache parity');
check($legacy['metering']===$migrated['metering'],'metering flag parity');

$oldError=syndamorph_models_generate('anthropic','claude-haiku-5-5',$system,'token-limit',2048);
$newError=smpc_models_generate_compatible('anthropic','claude-haiku-5-5',$system,'token-limit',2048);
check(is_wp_error($oldError)&&is_wp_error($newError),'both reject token ceiling');
check($oldError->get_error_code()===$newError->get_error_code(),'error code parity');
check($oldError->get_error_data()['usage']===$newError->get_error_data()['usage'],'failed usage preserved');
check($newError->get_error_data()['stopReason']==='max_tokens','stop reason retained');

if(function_exists('curl_init')){
    $deltas=[];
    $stream=smpc_models_generate_compatible('anthropic','claude-haiku-5-5',$system,'stream-case',2048,
        true,static function(string $chunk)use(&$deltas):void{$deltas[]=$chunk;});
    check(!is_wp_error($stream),'stream transport completes');
    check(implode('',$deltas)===$stream['text'],'stream callbacks match final text');
    check($stream['usage']['cacheReadTokens']===20,'stream final cache usage');
    check($stream['metering']==='provider_reported','stream final metering');
    echo "SSE callback fixture PASS\n";
}else{
    echo "SSE fixture skipped: PHP cURL unavailable\n";
}
echo "REAL-SOURCE generation contract replay PASS\n";
