<?php

namespace {
define('TRIGGER_SEVERITY_WARNING', 2);
define('TRIGGER_SEVERITY_DISASTER', 5);
define('EVENT_SOURCE_TRIGGERS', 0);
define('EVENT_OBJECT_TRIGGER', 0);

class CControllerResponseData {
	public function __construct(public array $data) {}
}
class TestWidgetRegistration {
	public function getDefaultName(): string { return 'Technitium Box'; }
}
class CControllerDashboardWidgetView {
	public array $fields_values = [];
	public TestWidgetRegistration $widget;
	public ?CControllerResponseData $response = null;
	public function __construct() { $this->widget = new TestWidgetRegistration(); }
	protected function getInput(string $name, mixed $default): mixed { return $default; }
	protected function getDebugMode(): bool { return false; }
	protected function setResponse(CControllerResponseData $response): void { $this->response = $response; }
}
class ApiEndpoint {
	public function __construct(private string $name) {}
	public function get(array $options): array {
		API::$calls[] = [$this->name, $options];
		return API::$responses[$this->name] ?? [];
	}
}
class API {
	public static array $calls = [];
	public static array $responses = [];
	public static function Host(): ApiEndpoint { return new ApiEndpoint('Host'); }
	public static function Trigger(): ApiEndpoint { return new ApiEndpoint('Trigger'); }
	public static function Problem(): ApiEndpoint { return new ApiEndpoint('Problem'); }
	public static function Item(): ApiEndpoint { return new ApiEndpoint('Item'); }
}

$module_root = getenv('MODULE_ROOT') ?: '/work/technitium_box';
require $module_root . '/actions/WidgetView.php';

class TestWidgetView extends \Modules\TechnitiumBox\Actions\WidgetView {
	public function run(array $fields): array {
		$this->fields_values = $fields;
		$this->doAction();
		return $this->response->data;
	}
}
function expect(bool $condition, string $message): void {
	if (!$condition) { throw new RuntimeException($message); }
}

API::$responses = [
	'Host' => [['name' => 'DNS Resolver 01']],
	'Trigger' => ['1001' => [], '1002' => []],
	'Problem' => [
		['eventid' => '2001', 'objectid' => '1001', 'severity' => '2', 'name' => 'Query rate low'],
		['eventid' => '2002', 'objectid' => '1002', 'severity' => '5', 'name' => 'Resolver unavailable']
	],
	'Item' => [
		['itemid' => '3001', 'key_' => 'technitium.lasthour.queries', 'lastvalue' => '1234', 'units' => ''],
		['itemid' => '3002', 'key_' => 'technitium.lasthour.serverfail', 'lastvalue' => '7', 'units' => ''],
		['itemid' => '3003', 'key_' => 'technitium.version', 'lastvalue' => '13.6.0', 'units' => ''],
		['itemid' => '3004', 'key_' => 'technitium.update.available', 'lastvalue' => '1', 'units' => '']
	]
];
$result = (new TestWidgetView())->run([
	'hostids' => ['42'],
	'min_severity' => 2,
	'stat_queries' => 1,
	'stat_serverfail' => 1,
	'stat_recursive' => 1,
	'show_version' => 1,
	'show_update' => 1
]);
expect($result['box']['configured'] === true, 'host should be configured');
expect($result['box']['title'] === 'DNS Resolver 01', 'host title mismatch');
expect($result['box']['count'] === 2, 'problem count mismatch');
expect($result['box']['worst_severity'] === 5, 'worst severity mismatch');
expect($result['box']['stats'][0]['value'] === '1234', 'query stat mismatch');
expect($result['box']['stats'][2]['missing'] === true, 'missing recursive item must be explicit');
expect($result['box']['version'] === '13.6.0', 'version mismatch');
expect($result['box']['update_available'] === true, 'update flag mismatch');
$trigger_call = array_values(array_filter(API::$calls, fn($call) => $call[0] === 'Trigger'))[0][1];
expect($trigger_call['hostids'] === ['42'], 'Trigger.get host filter missing');
expect($trigger_call['monitored'] === true, 'monitored trigger filter missing');
expect($trigger_call['skipDependent'] === true, 'dependent trigger filter missing');
$problem_call = array_values(array_filter(API::$calls, fn($call) => $call[0] === 'Problem'))[0][1];
expect($problem_call['recent'] === false, 'recent problems must be excluded');
expect($problem_call['symptom'] === false, 'symptoms must be excluded');
expect($problem_call['suppressed'] === false, 'suppressed problems must be excluded');

API::$calls = [];
API::$responses = [];
$result = (new TestWidgetView())->run(['hostids' => []]);
expect($result['box']['configured'] === false, 'empty host scope should be unconfigured');
expect(count(API::$calls) === 0, 'empty scope must not query Zabbix APIs');

class CDiv {
	public function __construct(mixed $item = null) {}
	public function addClass(string $class): self { return $this; }
}
class CWidgetView {
	public static array $last_vars = [];
	public function __construct(array $data) {}
	public function addItem(mixed $item): self { return $this; }
	public function setVar(string $name, mixed $value): self { self::$last_vars[$name] = $value; return $this; }
	public function show(): void {}
}
$data = ['box' => ['count' => 1, 'worst_severity' => 4]];
require $module_root . '/views/widget.view.php';
expect(CWidgetView::$last_vars['box'] === $data['box'], 'view did not export box payload');

echo "Technitium Box PHP integration checks passed\n";
}
