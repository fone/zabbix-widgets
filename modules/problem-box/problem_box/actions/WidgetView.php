<?php

namespace Modules\ProblemBox\Actions;

use CControllerDashboardWidgetView;
use CControllerResponseData;
use API;

use Modules\ProblemBox\Includes\WidgetForm;

/**
 * Problem Box view controller.
 *
 * Trigger-first query (enabled, monitored, non-dependent triggers) so the list
 * agrees with the native Problems widget and your alerting - no orphaned or
 * dependency-suppressed problems leak in.
 */
class WidgetView extends CControllerDashboardWidgetView {

	protected function doAction(): void {
		$fields = $this->fields_values;

		$scope_type   = (int) ($fields['scope_type'] ?? WidgetForm::SCOPE_GROUP);
		$min_severity = (int) ($fields['min_severity'] ?? TRIGGER_SEVERITY_NOT_CLASSIFIED);
		$limit        = (int) ($fields['limit'] ?? 25);
		if ($limit < 1) {
			$limit = 25;
		}

		$hostids  = (array) ($fields['hostids'] ?? []);
		$groupids = (array) ($fields['groupids'] ?? []);

		$configured = ($scope_type == WidgetForm::SCOPE_GROUP) ? (bool) $groupids : (bool) $hostids;

		// ---- scope display name --------------------------------------------
		$scope_name = '';
		if ($scope_type == WidgetForm::SCOPE_GROUP && $groupids) {
			$groups = API::HostGroup()->get(['output' => ['name'], 'groupids' => $groupids]);
			$scope_name = $groups ? $groups[0]['name'] : '';
		}
		elseif ($scope_type == WidgetForm::SCOPE_HOST && $hostids) {
			$hosts = API::Host()->get(['output' => ['name'], 'hostids' => $hostids]);
			$scope_name = $hosts ? $hosts[0]['name'] : '';
		}

		$title = (isset($fields['title']) && $fields['title'] !== '')
			? $fields['title']
			: ($scope_name !== '' ? $scope_name : 'Problems');

		// ---- trigger-first problem query -----------------------------------
		$rows = [];
		$count = 0;

		if ($configured) {
			$severities = [];
			for ($s = $min_severity; $s <= TRIGGER_SEVERITY_DISASTER; $s++) {
				$severities[] = $s;
			}

			$trigger_filter = [
				'output'        => [],
				'monitored'     => true,
				'skipDependent' => true,
				'preservekeys'  => true
			];
			if ($scope_type == WidgetForm::SCOPE_GROUP) {
				$trigger_filter['groupids'] = $groupids;
			}
			else {
				$trigger_filter['hostids'] = $hostids;
			}

			$trigs = API::Trigger()->get($trigger_filter);
			$trigger_ids = array_keys($trigs);

			if ($trigger_ids) {
				$problems = API::Problem()->get([
					'output'      => ['eventid', 'severity', 'name', 'objectid', 'clock'],
					'source'      => EVENT_SOURCE_TRIGGERS,
					'object'      => EVENT_OBJECT_TRIGGER,
					'objectids'   => $trigger_ids,
					'severities'  => $severities,
					'suppressed'  => false,
					'recent'      => false,
					'symptom'     => false,
					'sortfield'   => ['eventid'],
					'sortorder'   => ZBX_SORT_DOWN
				]);

				$count = count($problems);

				// resolve host names + ids for the triggers behind these problems
				$obj_ids = array_column($problems, 'objectid');
				$trigger_hosts = [];
				if ($obj_ids) {
					$th = API::Trigger()->get([
						'output'       => ['triggerid'],
						'selectHosts'  => ['hostid', 'name'],
						'triggerids'   => array_values(array_unique($obj_ids)),
						'preservekeys' => true
					]);
					foreach ($th as $tid => $t) {
						$trigger_hosts[$tid] = [
							'name'   => $t['hosts'][0]['name'] ?? '',
							'hostid' => $t['hosts'][0]['hostid'] ?? ''
						];
					}
				}

				// Sort by severity descending, then newest event first.
				usort($problems, static function ($a, $b) {
					$severity_order = (int) $b['severity'] <=> (int) $a['severity'];
					return $severity_order !== 0
						? $severity_order
						: (int) $b['eventid'] <=> (int) $a['eventid'];
				});

				foreach (array_slice($problems, 0, $limit) as $p) {
					$h = $trigger_hosts[$p['objectid']] ?? ['name' => '', 'hostid' => ''];
					$rows[] = [
						'host'     => $h['name'],
						'hostid'   => $h['hostid'],
						'problem'  => $p['name'],
						'severity' => (int) $p['severity'],
						'eventid'  => $p['eventid']
					];
				}
			}
		}

		$this->setResponse(new CControllerResponseData([
			'name' => $this->getInput('name', $this->widget->getDefaultName()),
			'pbox' => [
				'configured' => $configured,
				'title'      => $title,
				'count'      => $count,
				'rows'       => $rows,
				'show_links' => (int) ($fields['show_links'] ?? 1)
			],
			'user' => [
				'debug_mode' => $this->getDebugMode()
			]
		]));
	}
}
