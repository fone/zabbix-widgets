<?php

/**
 * Technitium Box widget view.
 *
 * @var CView $this
 * @var array $data
 */

$box = (new CDiv())->addClass('technitium-box');
$wrap = (new CDiv($box))->addClass('technitium-box-wrap');

(new CWidgetView($data))
	->addItem($wrap)
	->setVar('box', $data['box'] ?? [])
	->show();
