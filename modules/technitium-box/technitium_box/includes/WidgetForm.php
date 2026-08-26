<?php

namespace Modules\TechnitiumBox\Includes;

use Zabbix\Widgets\CWidgetForm;
use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldMultiSelectHost,
	CWidgetFieldSelect,
	CWidgetFieldTextBox
};

/**
 * Technitium Box widget form (single host, stat toggles).
 *
 * Requires the companion Technitium template on the target host. The widget
 * resolves standard technitium.* item keys on the chosen host; the user only
 * picks the host and toggles which stats to show.
 */
class WidgetForm extends CWidgetForm {

	public function addFields(): self {
		return $this
			->addField(
				(new CWidgetFieldMultiSelectHost('hostids', _('Host')))->setMultiple(false)
			)
			->addField(new CWidgetFieldTextBox('title', _('Title')))

			// stat toggles (default: queries + serverfail on)
			->addField((new CWidgetFieldCheckBox('stat_queries',   _('Queries (last hour)')))->setDefault(1))
			->addField((new CWidgetFieldCheckBox('stat_serverfail',_('SERVFAIL (last hour)')))->setDefault(1))
			->addField((new CWidgetFieldCheckBox('stat_recursive', _('Recursive (last hour)')))->setDefault(0))
			->addField((new CWidgetFieldCheckBox('stat_clients',   _('Clients (last hour)')))->setDefault(0))
			->addField((new CWidgetFieldCheckBox('stat_cached',    _('Cached')))->setDefault(0))
			->addField((new CWidgetFieldCheckBox('stat_nxdomain',  _('NXDOMAIN')))->setDefault(0))
			->addField((new CWidgetFieldCheckBox('stat_blocked',   _('Blocked')))->setDefault(0))
			->addField((new CWidgetFieldCheckBox('stat_dropped',   _('Dropped')))->setDefault(0))

			// version footer toggles
			->addField((new CWidgetFieldCheckBox('show_version', _('Show version')))->setDefault(0))
			->addField((new CWidgetFieldCheckBox('show_update',  _('Flag available update')))->setDefault(0))

			->addField(
				(new CWidgetFieldSelect('min_severity', _('Minimum severity'), [
					TRIGGER_SEVERITY_NOT_CLASSIFIED => _('Not classified'),
					TRIGGER_SEVERITY_INFORMATION    => _('Information'),
					TRIGGER_SEVERITY_WARNING        => _('Warning'),
					TRIGGER_SEVERITY_AVERAGE        => _('Average'),
					TRIGGER_SEVERITY_HIGH           => _('High'),
					TRIGGER_SEVERITY_DISASTER       => _('Disaster')
				]))->setDefault(TRIGGER_SEVERITY_WARNING)
			)
			->addField((new CWidgetFieldCheckBox('show_count', _('Show problem count')))->setDefault(1))
			->addField((new CWidgetFieldCheckBox('pulse', _('Pulse on High/Disaster')))->setDefault(1));
	}
}
