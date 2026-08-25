<?php

namespace Modules\StatusBox\Actions;

use API;
use CControllerDashboardWidgetView;
use CControllerResponseData;
use Modules\StatusBox\Includes\WidgetForm;

/**
 * Status Box view controller.
 *
 * Resolves monitored, non-dependent triggers for the selected host or host
 * group, then returns unresolved root problems at or above the configured
 * severity floor.
 */
class WidgetView extends CControllerDashboardWidgetView {

	protected function doAction(): void {
		$fields = $this->fields_values;
		$scope_type = (int) ($fields['scope_type'] ?? WidgetForm::SCOPE_GROUP);
		$min_severity = (int) ($fields['min_severity'] ?? TRIGGER_SEVERITY_WARNING);

		$hostids = array_values(array_filter((array) ($fields['hostids'] ?? []), 'is_scalar'));
		$groupids = array_values(array_filter((array) ($fields['groupids'] ?? []), 'is_scalar'));
		$scope_ids = $scope_type == WidgetForm::SCOPE_GROUP ? $groupids : $hostids;
		$configured = $scope_ids !== [];

		$scope_name = '';
		if ($scope_type == WidgetForm::SCOPE_GROUP && $groupids) {
			$groups = API::HostGroup()->get([
				'output' => ['name'],
				'groupids' => $groupids
			]);
			$scope_name = $groups ? $groups[0]['name'] : '';
		}
		elseif ($scope_type == WidgetForm::SCOPE_HOST && $hostids) {
			$hosts = API::Host()->get([
				'output' => ['name'],
				'hostids' => $hostids
			]);
			$scope_name = $hosts ? $hosts[0]['name'] : '';
		}

		$title = isset($fields['title']) && $fields['title'] !== ''
			? $fields['title']
			: $scope_name;

		$severities = [];
		for ($severity = $min_severity; $severity <= TRIGGER_SEVERITY_DISASTER; $severity++) {
			$severities[] = $severity;
		}

		$problems = [];
		if ($configured) {
			$trigger_options = [
				'output' => [],
				'monitored' => true,
				'skipDependent' => true,
				'preservekeys' => true
			];

			if ($scope_type == WidgetForm::SCOPE_GROUP) {
				$trigger_options['groupids'] = $groupids;
			}
			else {
				$trigger_options['hostids'] = $hostids;
			}

			$triggers = API::Trigger()->get($trigger_options);
			if ($triggers) {
				$problems = API::Problem()->get([
					'output' => ['eventid', 'severity', 'name'],
					'source' => EVENT_SOURCE_TRIGGERS,
					'object' => EVENT_OBJECT_TRIGGER,
					'objectids' => array_keys($triggers),
					'severities' => $severities,
					'recent' => false,
					'symptom' => false
				]);
			}
		}

		$count = is_array($problems) ? count($problems) : 0;
		$worst_severity = -1;
		$worst_name = '';
		foreach ($problems as $problem) {
			if ((int) $problem['severity'] > $worst_severity) {
				$worst_severity = (int) $problem['severity'];
				$worst_name = (string) $problem['name'];
			}
		}

		$this->setResponse(new CControllerResponseData([
			'name' => $this->getInput('name', $this->widget->getDefaultName()),
			'box' => [
				'title' => $title,
				'configured' => $configured,
				'count' => $count,
				'worst_severity' => $worst_severity,
				'worst_name' => $worst_name,
				'show_count' => (int) ($fields['show_count'] ?? 1),
				'show_name' => (int) ($fields['show_name'] ?? 1),
				'pulse' => (int) ($fields['pulse'] ?? 1)
			],
			'user' => [
				'debug_mode' => $this->getDebugMode()
			]
		]));
	}
}
