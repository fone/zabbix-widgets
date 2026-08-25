<?php

namespace Modules\StatusBox;

use Zabbix\Core\CWidget;

class Widget extends CWidget {

	public function getDefaultName(): string {
		return _('Status Box');
	}
}
