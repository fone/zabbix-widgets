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
	public function getDefaultName(): string { return 'Status Box'; }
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
	public static function HostGroup(): ApiEndpoint { return new ApiEndpoint('HostGroup'); }
	public static function Host(): ApiEndpoint { return new ApiEndpoint('Host'); }
	public static function Trigger(): ApiEndpoint { return new ApiEndpoint('Trigger'); }
	public static function Problem(): ApiEndpoint { return new ApiEndpoint('Problem'); }
}
}

namespace Modules\StatusBox\Includes {
class WidgetForm {
	public const SCOPE_HOST = 0;
	public const SCOPE_GROUP = 1;
}
}

namespace {
$module_root = getenv('MODULE_ROOT') ?: '/work/status_box';
require $module_root . '/actions/WidgetView.php';

class TestWidgetView extends \Modules\StatusBox\Actions\WidgetView {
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
	'Host' => [['name' => 'Router 01']],
	'Trigger' => ['1001' => [], '1002' => []],
	'Problem' => [
		['eventid' => '2001', 'severity' => '2', 'name' => 'Packet loss'],
		['eventid' => '2002', 'severity' => '5', 'name' => 'Router unreachable']
	]
];
$result = (new TestWidgetView())->run([
	'scope_type' => 0,
	'hostids' => ['42'],
	'min_severity' => 2
]);
expect($result['box']['configured'] === true, 'host scope should be configured');
expect($result['box']['title'] === 'Router 01', 'host title mismatch');
expect($result['box']['count'] === 2, 'problem count should be 2');
expect($result['box']['worst_severity'] === 5, 'worst severity should be Disaster');
expect($result['box']['worst_name'] === 'Router unreachable', 'worst problem name mismatch');
$trigger_call = array_values(array_filter(API::$calls, fn($call) => $call[0] === 'Trigger'))[0][1];
expect($trigger_call['hostids'] === ['42'], 'Trigger.get host filter missing');
expect($trigger_call['monitored'] === true, 'monitored trigger filter missing');
expect($trigger_call['skipDependent'] === true, 'dependent trigger filter missing');
$problem_call = array_values(array_filter(API::$calls, fn($call) => $call[0] === 'Problem'))[0][1];
expect($problem_call['recent'] === false, 'recent problems must be excluded');
expect($problem_call['symptom'] === false, 'symptoms must be excluded');

API::$calls = [];
API::$responses = [
	'HostGroup' => [['name' => 'DNS Servers']],
	'Trigger' => ['3001' => []],
	'Problem' => [['eventid' => '4001', 'severity' => '4', 'name' => 'Critical vulnerabilities']]
];
$result = (new TestWidgetView())->run(['scope_type' => 1, 'groupids' => ['9']]);
expect($result['box']['title'] === 'DNS Servers', 'group title mismatch');
expect($result['box']['count'] === 1, 'group problem count mismatch');
$trigger_call = array_values(array_filter(API::$calls, fn($call) => $call[0] === 'Trigger'))[0][1];
expect($trigger_call['groupids'] === ['9'], 'Trigger.get group filter missing');

API::$calls = [];
API::$responses = [];
$result = (new TestWidgetView())->run(['scope_type' => 1, 'groupids' => []]);
expect($result['box']['configured'] === false, 'empty scope should be unconfigured');
expect(count(array_filter(API::$calls, fn($call) => $call[0] === 'Problem')) === 0, 'empty scope queried all problems');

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

echo "Status Box PHP integration checks passed\n";
}
