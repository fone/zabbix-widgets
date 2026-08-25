<?php

namespace Modules\StatusBanner\Actions;

use CControllerDashboardWidgetView;
use CControllerResponseData;
use API;

use Modules\StatusBanner\Includes\WidgetForm;

/**
 * Status Banner view controller.
 *
 * Queries active problems for the configured scope and returns the worst
 * severity + count. The payload is placed at the top level of the response;
 * the JS setContents(response) reads response.banner and paints.
 */
class WidgetView extends CControllerDashboardWidgetView {

	protected function doAction(): void {
		$fields = $this->fields_values;

		$scope_type   = (int) ($fields['scope_type'] ?? WidgetForm::SCOPE_GROUP);
		$min_severity = (int) ($fields['min_severity'] ?? TRIGGER_SEVERITY_WARNING);

		$hostids  = array_values(array_filter((array) ($fields['hostids'] ?? []), 'is_scalar'));
		$groupids = array_values(array_filter((array) ($fields['groupids'] ?? []), 'is_scalar'));
		$scope_ids = $scope_type == WidgetForm::SCOPE_GROUP ? $groupids : $hostids;
		$configured = $scope_ids !== [];

		// ---- resolve display name -------------------------------------------
		$scope_name = '';

		if ($scope_type == WidgetForm::SCOPE_GROUP && $groupids) {
			$groups = API::HostGroup()->get([
				'output'   => ['name'],
				'groupids' => $groupids
			]);
			$scope_name = $groups ? $groups[0]['name'] : '';
		}
		elseif ($scope_type == WidgetForm::SCOPE_HOST && $hostids) {
			$hosts = API::Host()->get([
				'output'  => ['name'],
				'hostids' => $hostids
			]);
			$scope_name = $hosts ? $hosts[0]['name'] : '';
		}

		$title = (isset($fields['title']) && $fields['title'] !== '')
			? $fields['title']
			: $scope_name;

		// ---- severity list --------------------------------------------------
		$severities = [];
		for ($s = $min_severity; $s <= TRIGGER_SEVERITY_DISASTER; $s++) {
			$severities[] = $s;
		}

		// Resolve monitored, non-dependent triggers first. This keeps the banner
		// aligned with Zabbix's current Problems view and avoids counting stale
		// problems that belong to disabled or dependent triggers.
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

		// Find the worst problem in PHP (API only sorts by eventid).
		$worst_severity = -1;
		$worst_name = '';
		if ($count > 0) {
			foreach ($problems as $p) {
				if ((int) $p['severity'] > $worst_severity) {
					$worst_severity = (int) $p['severity'];
					$worst_name = $p['name'];
				}
			}
		}

		// ---- response: banner payload at top level --------------------------
		$this->setResponse(new CControllerResponseData([
			'name' => $this->getInput('name', $this->widget->getDefaultName()),
			'banner' => [
				'title'          => $title,
				'configured'     => $configured,
				'count'          => $count,
				'worst_severity' => $worst_severity,
				'worst_name'     => $worst_name,
				'size'           => (int) ($fields['size']       ?? 0),
				'show_count'     => (int) ($fields['show_count'] ?? 1),
				'show_name'      => (int) ($fields['show_name']  ?? 1),
				'pulse'          => (int) ($fields['pulse']      ?? 1)
			],
			'user' => [
				'debug_mode' => $this->getDebugMode()
			]
		]));
	}
}
