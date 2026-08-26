<?php

namespace Modules\TechnitiumBox;

use Zabbix\Core\CWidget;

class Widget extends CWidget {

	public function getDefaultName(): string {
		return _('Technitium Box');
	}
}
