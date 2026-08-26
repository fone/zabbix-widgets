<?php

namespace {
define('TRIGGER_SEVERITY_NOT_CLASSIFIED', 0);
define('TRIGGER_SEVERITY_DISASTER', 5);
define('EVENT_SOURCE_TRIGGERS', 0);
define('EVENT_OBJECT_TRIGGER', 0);
define('ZBX_SORT_DOWN', 'DESC');

class CControllerResponseData {
	public function __construct(public array $data) {}
}
class TestWidgetRegistration {
	public function getDefaultName(): string { return 'Problem Box'; }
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
		if ($this->name === 'Trigger' && isset($options['triggerids'])) {
			return API::$responses['TriggerHosts'] ?? [];
		}
		return API::$responses[$this->name] ?? [];
	}
}
class API {
	public static array $calls = [];
	public static array $responses = [];
	public static function HostGroup(): ApiEndpoint { return new ApiEndpoint('HostGroup'); }
	public static function Host(): ApiEndpoint { return new ApiEndpoint('Host'); }
	public static function Trigger(): ApiEndpoint { return new ApiEndpoint('Trigger'); }
	public static function Problem(): ApiEndpoint { return new ApiEndpoint('Problem'); }
}
}

namespace Modules\ProblemBox\Includes {
class WidgetForm {
	public const SCOPE_HOST = 0;
	public const SCOPE_GROUP = 1;
}
}

namespace {
$module_root = getenv('MODULE_ROOT') ?: '/work/problem_box';
require $module_root . '/actions/WidgetView.php';

class TestWidgetView extends \Modules\ProblemBox\Actions\WidgetView {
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
	'HostGroup' => [['name' => 'Core Services']],
	'Trigger' => ['1001' => [], '1002' => []],
	'Problem' => [
		['eventid' => '2001', 'objectid' => '1001', 'clock' => '1', 'severity' => '2', 'name' => 'Packet loss'],
		['eventid' => '2002', 'objectid' => '1002', 'clock' => '2', 'severity' => '5', 'name' => 'Service unavailable'],
		['eventid' => '2003', 'objectid' => '1001', 'clock' => '3', 'severity' => '5', 'name' => 'Newer high-severity problem']
	],
	'TriggerHosts' => [
		'1001' => ['hosts' => [['hostid' => '41', 'name' => 'Gateway 01']]],
		'1002' => ['hosts' => [['hostid' => '42', 'name' => 'DNS Resolver 01']]]
	]
];
$result = (new TestWidgetView())->run([
	'scope_type' => 1,
	'groupids' => ['9'],
	'min_severity' => 0,
	'limit' => 1,
	'show_links' => 1
]);
expect($result['pbox']['configured'] === true, 'group scope should be configured');
expect($result['pbox']['title'] === 'Core Services', 'group title mismatch');
expect($result['pbox']['count'] === 3, 'full problem count must not be truncated');
expect(count($result['pbox']['rows']) === 1, 'row limit mismatch');
expect($result['pbox']['rows'][0]['problem'] === 'Newer high-severity problem', 'newest event should win severity ties');
expect($result['pbox']['rows'][0]['hostid'] === '41', 'host lookup mismatch');
$trigger_call = array_values(array_filter(API::$calls, fn($call) => $call[0] === 'Trigger' && isset($call[1]['groupids'])))[0][1];
expect($trigger_call['groupids'] === ['9'], 'Trigger.get group filter missing');
expect($trigger_call['monitored'] === true, 'monitored trigger filter missing');
expect($trigger_call['skipDependent'] === true, 'dependent trigger filter missing');
$problem_call = array_values(array_filter(API::$calls, fn($call) => $call[0] === 'Problem'))[0][1];
expect($problem_call['recent'] === false, 'recent problems must be excluded');
expect($problem_call['symptom'] === false, 'symptoms must be excluded');
expect($problem_call['suppressed'] === false, 'suppressed problems must be excluded');

API::$calls = [];
API::$responses = [];
$result = (new TestWidgetView())->run(['scope_type' => 0, 'hostids' => []]);
expect($result['pbox']['configured'] === false, 'empty host scope should be unconfigured');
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
$data = ['pbox' => ['count' => 1, 'rows' => []]];
require $module_root . '/views/widget.view.php';
expect(CWidgetView::$last_vars['pbox'] === $data['pbox'], 'view did not export pbox payload');

echo "Problem Box PHP integration checks passed\n";
}
