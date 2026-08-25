<?php

namespace Modules\StatusBanner;

use Zabbix\Core\CWidget;

/**
 * Status Banner widget.
 *
 * Registration class. Zabbix discovers the widget through manifest.json;
 * this class exists so the module namespace resolves and so the default
 * name can be provided. No custom behaviour is needed here for a simple
 * widget — the form (includes/WidgetForm.php), the view controller
 * (actions/WidgetView.php) and the JS view (assets/js/class.widget.js)
 * do the work.
 */
class Widget extends CWidget {

	public function getDefaultName(): string {
		return _('Status Banner');
	}
}
