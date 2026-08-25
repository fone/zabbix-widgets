class CWidgetStatusBox extends CWidget {

	static SEVERITIES = {
		'-2': { color: '#97AAB3', text: 'dark', label: 'Not configured' },
		'-1': { color: '#59DB8F', text: 'light', label: 'Operational' },
		'0': { color: '#97AAB3', text: 'dark', label: 'Not classified' },
		'1': { color: '#7499FF', text: 'light', label: 'Information' },
		'2': { color: '#FFC859', text: 'dark', label: 'Warning' },
		'3': { color: '#FFA059', text: 'dark', label: 'Average' },
		'4': { color: '#E97659', text: 'light', label: 'High' },
		'5': { color: '#E45959', text: 'light', label: 'Disaster' }
	};

	onResize() {
		this._syncLayout();
	}

	// Match Honeycomb: the widget owns its internal spacing so pulse clearance
	// is predictable at every dashboard grid size.
	hasPadding() {
		return false;
	}

	setContents(response) {
		super.setContents(response);
		this._paint(response.box || {});
	}

	_paint(data) {
		const box = this._body.querySelector('.status-box');
		if (!box) {
			return;
		}

		const configured = data.configured !== false;
		const severity = String(configured ? (data.worst_severity ?? -1) : -2);
		const state = CWidgetStatusBox.SEVERITIES[severity] || CWidgetStatusBox.SEVERITIES['-1'];
		const count = Number.parseInt(data.count, 10) || 0;
		const title = data.title || (configured ? 'Status Box' : 'Not configured');
		const worstName = data.worst_name || '';
		const showCount = String(data.show_count) === '1';
		const showName = String(data.show_name) === '1';
		const pulse = String(data.pulse) === '1';

		box.innerHTML = '';
		box.style.backgroundColor = state.color;
		box.classList.toggle('text-dark', state.text === 'dark');
		box.classList.toggle('text-light', state.text === 'light');

		const header = document.createElement('div');
		header.className = 'status-box-header';

		const stateElement = document.createElement('div');
		stateElement.className = 'status-box-state';
		const dot = document.createElement('span');
		dot.className = 'status-box-dot';
		const stateLabel = document.createElement('span');
		stateLabel.className = 'status-box-state-label';
		stateLabel.textContent = state.label;
		stateElement.appendChild(dot);
		stateElement.appendChild(stateLabel);
		header.appendChild(stateElement);

		if (configured && showCount) {
			const countElement = document.createElement('div');
			countElement.className = 'status-box-count';
			const countValue = document.createElement('strong');
			countValue.textContent = String(count);
			const countLabel = document.createElement('small');
			countLabel.textContent = count === 1 ? 'problem' : 'problems';
			countElement.appendChild(countValue);
			countElement.appendChild(countLabel);
			header.appendChild(countElement);
		}

		const scope = document.createElement('div');
		scope.className = 'status-box-scope';
		scope.textContent = title;

		const detail = document.createElement('div');
		detail.className = 'status-box-detail';
		if (!configured) {
			detail.textContent = 'Select a host or host group';
		}
		else if (count === 0 || severity === '-1') {
			detail.textContent = 'All systems operational';
		}
		else if (showName && worstName !== '') {
			detail.textContent = worstName;
		}
		else {
			detail.textContent = state.label + ' severity problem';
		}

		box.appendChild(header);
		box.appendChild(scope);
		box.appendChild(detail);

		const shouldPulse = pulse && count > 0 && (severity === '4' || severity === '5');
		box.classList.toggle('pulsing', shouldPulse);
		this._syncLayout();
	}

	_syncLayout() {
		const box = this._body?.querySelector('.status-box');
		if (!box || typeof box.getBoundingClientRect !== 'function') {
			return;
		}

		const {width, height} = box.getBoundingClientRect();
		box.classList.toggle('is-compact', width < 260 || height < 150);
		box.classList.toggle('is-tiny', width < 180 || height < 95);
	}
}
