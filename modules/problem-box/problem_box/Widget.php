<?php

namespace Modules\ProblemBox;

use Zabbix\Core\CWidget;

class Widget extends CWidget {

	public function getDefaultName(): string {
		return _('Problem Box');
	}
}
