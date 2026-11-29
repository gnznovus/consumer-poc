<?php
/** Offline four-stage ownership fixture; no WordPress runtime or paid inference. */
declare(strict_types=1);
define('ABSPATH', __DIR__);
class WP_Error {
    public function __construct(private string $code,private string $message='') {}
    public function get_error_code(): string {return $this->code;}
}
function is_wp_error($value): bool {return $value instanceof WP_Error;}
function add_action($hook,$fn): void {}
function esc_html($value): string {return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function wp_json_encode($value,$flags=0): string {return json_encode($value,$flags);}
function wp_generate_uuid4(): string {return '11111111-1111-4111-8111-111111111111';}
function get_current_user_id(): int {return 1;}
const HOUR_IN_SECONDS=3600;
$GLOBALS['fixture_transients']=[];
function set_transient($key,$value,$ttl): bool {$GLOBALS['fixture_transients'][$key]=$value;return true;}
function get_transient($key){return $GLOBALS['fixture_transients'][$key]??false;}
require dirname(__DIR__).'/syndamorph-poc-consumer.php';
function ck(bool $condition,string $reason): void {
    if(!$condition){fwrite(STDERR,"FAIL $reason\n");exit(1);}
}
$html='<h1>Hotel</h1><p>Welcome.</p>';
$job=smpc_team_start('Hotel',$html);
ck(is_array($job)&&$job['status']==='queued','consumer starts the job');
$row=smpc_team_load($job['id']);
ck($row!==false,'consumer owns checkpoint');
ck(smpc_team_prompt($row)['role']==='Source intake','role 1');
$row['step']=1;
ck(smpc_team_prompt($row)['role']==='Designer','role 2');
$row['step']=2;
ck(smpc_team_prompt($row)['role']==='Developer','role 3');
$row['step']=3;
ck(smpc_team_prompt($row)['role']==='Validator','role 4');
$roles=smpc_team_roles();
$answers=array(
    '{"summary":"Preserve content","constraints":[]}',
    '{"html":"<h1>Hotel</h1><p>Welcome.</p>"}',
    '{"html":"<h1>Hotel</h1><p>Welcome.</p>"}',
    '{"approved":true,"observations":[]}'
);
foreach($roles as $i=>$role){
  $answer=smpc_team_validate_answer($role,$answers[$i]);
  ck(is_array($answer),'valid consumer-owned '.$role.' contract');
  $row['answers'][$role]=$answer;
}
smpc_team_finish($row);
ck($row['job']['status']==='completed','consumer accepts exact content');
ck($row['job']['result']['blockCount']===2,'consumer compiles local Gutenberg');
$row['answers']['Developer']['html']='<h1>Hotel</h1><p>Changed.</p>';
smpc_team_finish($row);
ck($row['job']['status']==='failed','consumer rejects changed copy even with model approval');
ck($row['job']['error']==='consumer_validation_rejected','rejection is local');
echo "consumer-owned team fixture PASS\n";
