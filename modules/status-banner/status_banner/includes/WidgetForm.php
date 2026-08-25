<?php

namespace Modules\StatusBanner\Includes;

use Zabbix\Widgets\CWidgetForm;

use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldMultiSelectGroup,
	CWidgetFieldMultiSelectHost,
	CWidgetFieldRadioButtonList,
	CWidgetFieldSelect,
	CWidgetFieldTextBox
};

/**
 * Status Banner widget form.
 *
 * Fields:
 *   scope_type   - "host" or "group" (radio). Decides which selector is used.
 *   hostids      - host multiselect  (used when scope_type = host)
 *   groupids     - host group multiselect (used when scope_type = group)
 *   title        - optional label text shown on the banner (defaults to scope name)
 *   min_severity - severity floor; problems below this are ignored for colour
 *   size         - "regular" or "thin"
 *   show_count   - show "N problems"
 *   show_name    - show the worst trigger's name on the detail line
 *   pulse        - pulse animation when a High/Disaster problem is active
 */
class WidgetForm extends CWidgetForm {

	// scope_type values
	public const SCOPE_HOST  = 0;
	public const SCOPE_GROUP = 1;

	// size values
	public const SIZE_REGULAR = 0;
	public const SIZE_THIN    = 1;

	public function addFields(): self {
		return $this
			->addField(
				(new CWidgetFieldRadioButtonList('scope_type', _('Scope'), [
					self::SCOPE_HOST  => _('Host'),
					self::SCOPE_GROUP => _('Host group')
				]))->setDefault(self::SCOPE_GROUP)
			)
			->addField(
				new CWidgetFieldMultiSelectHost('hostids', _('Hosts'))
			)
			->addField(
				new CWidgetFieldMultiSelectGroup('groupids', _('Host groups'))
			)
			->addField(
				new CWidgetFieldTextBox('title', _('Title'))
			)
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
			->addField(
				(new CWidgetFieldRadioButtonList('size', _('Size'), [
					self::SIZE_REGULAR => _('Regular'),
					self::SIZE_THIN    => _('Thin')
				]))->setDefault(self::SIZE_REGULAR)
			)
			->addField(
				(new CWidgetFieldCheckBox('show_count', _('Show problem count')))
					->setDefault(1)
			)
			->addField(
				(new CWidgetFieldCheckBox('show_name', _('Show worst trigger name')))
					->setDefault(1)
			)
			->addField(
				(new CWidgetFieldCheckBox('pulse', _('Pulse on High/Disaster')))
					->setDefault(1)
			);
	}
}
