<?php

/**
 * Status Banner widget view.
 *
 * Renders a full-height wrapper containing the banner. The wrapper centers
 * the banner in the cell (removing dead space); the banner sizes to its
 * content. The JS class (CWidgetStatusBanner) receives the data through
 * setContents(response) and paints the .status-banner element.
 *
 * @var CView $this
 * @var array $data
 */

$banner = (new CDiv())->addClass('status-banner');

$wrap = (new CDiv($banner))->addClass('status-banner-wrap');

(new CWidgetView($data))
	->addItem($wrap)
	// CControllerResponseData values are not automatically exposed to the
	// widget's JavaScript response. Export the dynamic payload explicitly.
	->setVar('banner', $data['banner'] ?? [])
	->show();
