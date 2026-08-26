<?php

namespace Modules\ProblemBox\Includes;

use Zabbix\Widgets\CWidgetForm;
use Zabbix\Widgets\Fields\{
	CWidgetFieldCheckBox,
	CWidgetFieldIntegerBox,
	CWidgetFieldMultiSelectGroup,
	CWidgetFieldMultiSelectHost,
	CWidgetFieldRadioButtonList,
	CWidgetFieldSelect,
	CWidgetFieldTextBox
};

/**
 * Problem Box widget form.
 *
 * Host or host group scope; minimum severity; row limit; per-row link toggle.
 */
class WidgetForm extends CWidgetForm {

	public const SCOPE_HOST  = 0;
	public const SCOPE_GROUP = 1;

	public function addFields(): self {
		return $this
			->addField(
				(new CWidgetFieldRadioButtonList('scope_type', _('Scope'), [
					self::SCOPE_HOST  => _('Host'),
					self::SCOPE_GROUP => _('Host group')
				]))->setDefault(self::SCOPE_GROUP)
			)
			->addField(
				(new CWidgetFieldMultiSelectHost('hostids', _('Host')))->setMultiple(false)
			)
			->addField(
				(new CWidgetFieldMultiSelectGroup('groupids', _('Host group')))->setMultiple(false)
			)
			->addField(new CWidgetFieldTextBox('title', _('Title')))
			->addField(
				(new CWidgetFieldSelect('min_severity', _('Minimum severity'), [
					TRIGGER_SEVERITY_NOT_CLASSIFIED => _('Not classified'),
					TRIGGER_SEVERITY_INFORMATION    => _('Information'),
					TRIGGER_SEVERITY_WARNING        => _('Warning'),
					TRIGGER_SEVERITY_AVERAGE        => _('Average'),
					TRIGGER_SEVERITY_HIGH           => _('High'),
					TRIGGER_SEVERITY_DISASTER       => _('Disaster')
				]))->setDefault(TRIGGER_SEVERITY_NOT_CLASSIFIED)
			)
			->addField(
				(new CWidgetFieldIntegerBox('limit', _('Max rows')))->setDefault(25)
			)
			->addField(
				(new CWidgetFieldCheckBox('show_links', _('Show per-row link')))->setDefault(1)
			);
	}
}
