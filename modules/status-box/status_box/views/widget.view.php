<?php

/**
 * Status Box widget view.
 *
 * @var CView $this
 * @var array $data
 */

$box = (new CDiv())->addClass('status-box');
$wrap = (new CDiv($box))->addClass('status-box-wrap');

(new CWidgetView($data))
	->addItem($wrap)
	->setVar('box', $data['box'] ?? [])
	->show();
