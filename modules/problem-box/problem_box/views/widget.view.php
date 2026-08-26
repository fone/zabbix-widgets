<?php

/**
 * Problem Box widget view.
 *
 * @var CView $this
 * @var array $data
 */

$list = (new CDiv())->addClass('pbox');

(new CWidgetView($data))
	->addItem($list)
	->setVar('pbox', $data['pbox'] ?? [])
	->show();
