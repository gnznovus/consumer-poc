<?php
/** Offline mapping fixture: provider metadata stays remote and never includes API secrets. */
declare(strict_types=1);
define('ABSPATH',__DIR__);
class WP_Error {
    public function __construct(private string $code,private string $message='') {}
    public function get_error_code(): string{return $this->code;}
}
function is_wp_error($item): bool{return $item instanceof WP_Error;}
function sanitize_text_field($item): string{return strip_tags($item);}
require dirname(__DIR__).'/includes/production-model-catalog.php';
function ck(bool $ok,string $why): void{if(!$ok){fwrite(STDERR,"FAIL: $why\n");exit(1);}}
$raw=[
  'provider'=>'anthropic','selectedModel'=>'fixture-model','enabled'=>true,'configured'=>true,
  'maxJobBudgetUsd'=>1.25,'pagination'=>'first_page_only','pricingSource'=>'server_reference',
  'checkedAt'=>'2026-11-29T00:00:00Z',
  'models'=>[
    ['id'=>'fixture-model','name'=>'Fixture Model','pricing'=>['input'=>0.1,'output'=>0.5],
      'maxOutputTokens'=>16384],
    ['id'=>'unpriced-model','name'=>'Unknown Pricing','pricing'=>null,'maxOutputTokens'=>0]
  ]
];
$result=smpc_catalog_normalize($raw,'anthropic');
ck(!is_wp_error($result),'valid catalog accepted');
ck($result['settings']['model']==='fixture-model','model selection mapped');
ck($result['settings']['inputPrice']===0.1,'input tariff mapped');
ck($result['settings']['outputPrice']===0.5,'output tariff mapped');
ck($result['models'][0]['maxOutputTokens']===16384,'token ceiling mapped');
ck($result['models'][1]['pricing']===null,'unknown prices never fabricated');
ck($result['has_more']===true,'first page is not misrepresented as complete');
ck(!str_contains(json_encode($result),'apiKey'),'no provider key');
ck(is_wp_error(smpc_catalog_normalize([...$raw,'provider'=>'openai'],'anthropic')),'provider mismatch denied');

function smpc_remote($method,$path) {
    if($method!=='GET'||$path!=='/api/capabilities/ai/settings')return new WP_Error('unexpected_route');
    return [
        'provider'=>'anthropic','selectedModel'=>'claude-haiku-5-5',
        'maxJobBudgetUsd'=>2,'enabled'=>true,'configured'=>true,'hasProviderCredential'=>true,
        'pricing'=>['input'=>0.1,'output'=>0.5], 'pricingSource'=>'server_reference'
    ];
}
$settings=smpc_models_settings_compatible();
ck(!is_wp_error($settings),'read only settings adapter works');
ck($settings['maxJobUsd']===2.0,'monthly job budget mapped');
ck($settings['inputPrice']===0.1,'server input price mapped');
ck($settings['outputPrice']===0.5,'server output price mapped');
ck($settings['hasProviderCredential']===true,'presence only, never raw credential');
ck(!str_contains(json_encode($settings),'apiKey'),'provider key omitted');
echo "consumer model catalog fixture PASS\n";
