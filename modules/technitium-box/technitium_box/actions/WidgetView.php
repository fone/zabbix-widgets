<?php

namespace Modules\TechnitiumBox\Actions;

use CControllerDashboardWidgetView;
use CControllerResponseData;
use API;

/**
 * Technitium Box view controller (single host, resolves stats by key).
 *
 * Requires the companion Technitium template on the host. The widget knows the
 * standard item keys and looks them up on the selected host - the user never
 * picks items, only the host and which stats to show.
 *
 * Two local reads, no HTTP:
 *   1. problem.get -> worst severity + count (tile colour)
 *   2. item.get by hostids + key_ -> the toggled stats' lastvalue
 */
class WidgetView extends CControllerDashboardWidgetView {

	// toggle field  =>  [item key, short label, kind]
	private const STAT_MAP = [
		'stat_queries'    => ['technitium.lasthour.queries',    'Queries',   'num'],
		'stat_serverfail' => ['technitium.lasthour.serverfail', 'SERVFAIL',  'sf'],
		'stat_recursive'  => ['technitium.lasthour.recursive',  'Recursive', 'num'],
		'stat_clients'    => ['technitium.lasthour.clients',    'Clients',   'num'],
		'stat_cached'     => ['technitium.cached',              'Cached',    'num'],
		'stat_nxdomain'   => ['technitium.nxdomain',            'NXDOMAIN',  'num'],
		'stat_blocked'    => ['technitium.blocked',             'Blocked',   'num'],
		'stat_dropped'    => ['technitium.dropped',             'Dropped',   'num']
	];

	protected function doAction(): void {
		$fields = $this->fields_values;

		$hostids = (array) ($fields['hostids'] ?? []);
		$min_severity = (int) ($fields['min_severity'] ?? TRIGGER_SEVERITY_WARNING);
		$configured = (bool) $hostids;

		// ---- host display name ---------------------------------------------
		$host_name = '';
		if ($configured) {
			$hosts = API::Host()->get(['output' => ['name'], 'hostids' => $hostids]);
			$host_name = $hosts ? $hosts[0]['name'] : '';
		}

		$title = (isset($fields['title']) && $fields['title'] !== '')
			? $fields['title']
			: $host_name;

		// ---- problems (colour) ---------------------------------------------
		$count = 0;
		$worst_severity = -1;
		$worst_name = '';

		if ($configured) {
			$severities = [];
			for ($s = $min_severity; $s <= TRIGGER_SEVERITY_DISASTER; $s++) {
				$severities[] = $s;
			}

			// Only consider currently-enabled, monitored, non-dependent triggers
			// on this host. This excludes orphaned problems whose trigger was
			// later disabled (those linger in the problem table and would
			// otherwise be counted even though the Problems widget hides them).
			$trigs = API::Trigger()->get([
				'output'       => [],
				'hostids'      => $hostids,
				'monitored'    => true,
				'skipDependent'=> true,
				'preservekeys' => true
			]);
			$trigger_ids = array_keys($trigs);

			$problems = $trigger_ids
				? API::Problem()->get([
					'output'     => ['eventid', 'severity', 'name', 'objectid'],
					'source'     => EVENT_SOURCE_TRIGGERS,
					'object'     => EVENT_OBJECT_TRIGGER,
					'objectids'  => $trigger_ids,
					'severities' => $severities,
					'suppressed' => false,
					'recent'     => false,
					'symptom'    => false
				])
				: [];

			$count = is_array($problems) ? count($problems) : 0;
			foreach ($problems as $p) {
				if ((int) $p['severity'] > $worst_severity) {
					$worst_severity = (int) $p['severity'];
					$worst_name = $p['name'];
				}
			}
		}

		// ---- resolve toggled stats by key on the host ----------------------
		$stats = [];
		if ($configured) {
			// which stats are toggled on, in display order
			$wanted = [];   // key => [label, kind]
			foreach (self::STAT_MAP as $field => $def) {
				if ((int) ($fields[$field] ?? 0) === 1) {
					$wanted[$def[0]] = ['label' => $def[1], 'kind' => $def[2]];
				}
			}

			if ($wanted) {
				$items = API::Item()->get([
					'output'  => ['itemid', 'key_', 'lastvalue', 'units'],
					'hostids' => $hostids,
					'filter'  => ['key_' => array_keys($wanted)],
					'webitems' => true
				]);

				// index found items by key
				$by_key = [];
				foreach ($items as $it) {
					$by_key[$it['key_']] = $it;
				}

				// build stats in the toggle order, marking any missing keys
				foreach ($wanted as $key => $meta) {
					if (isset($by_key[$key])) {
						$stats[] = [
							'label' => $meta['label'],
							'value' => $by_key[$key]['lastvalue'],
							'kind'  => $meta['kind'],
							'missing' => false
						];
					}
					else {
						$stats[] = [
							'label' => $meta['label'],
							'value' => null,
							'kind'  => $meta['kind'],
							'missing' => true
						];
					}
				}
			}
		}

		// ---- version / update footer (optional) ----------------------------
		$version = '';
		$update_available = false;
		$show_version = (int) ($fields['show_version'] ?? 0) === 1;
		$show_update  = (int) ($fields['show_update'] ?? 0) === 1;

		if ($configured && ($show_version || $show_update)) {
			$keys = [];
			if ($show_version) {
				$keys[] = 'technitium.version';
			}
			if ($show_update) {
				$keys[] = 'technitium.update.available';
			}

			$vitems = API::Item()->get([
				'output'  => ['key_', 'lastvalue'],
				'hostids' => $hostids,
				'filter'  => ['key_' => $keys],
				'webitems' => true
			]);

			foreach ($vitems as $it) {
				if ($it['key_'] === 'technitium.version') {
					$version = (string) $it['lastvalue'];
				}
				elseif ($it['key_'] === 'technitium.update.available') {
					$update_available = ((int) $it['lastvalue'] === 1);
				}
			}
		}

		$this->setResponse(new CControllerResponseData([
			'name' => $this->getInput('name', $this->widget->getDefaultName()),
			'box' => [
				'configured'     => $configured,
				'title'          => $title,
				'count'          => $count,
				'worst_severity' => $worst_severity,
				'worst_name'     => $worst_name,
				'stats'          => $stats,
				'version'        => $version,
				'update_available' => $update_available,
				'show_version'   => $show_version ? 1 : 0,
				'show_update'    => $show_update ? 1 : 0,
				'show_count'     => (int) ($fields['show_count'] ?? 1),
				'pulse'          => (int) ($fields['pulse'] ?? 1)
			],
			'user' => [
				'debug_mode' => $this->getDebugMode()
			]
		]));
	}
}
