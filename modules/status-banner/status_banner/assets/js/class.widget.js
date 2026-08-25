/*
 * Status Banner widget (client side).
 *
 * Extends CWidget. Uses setContents(response) — the correct render hook for
 * this Zabbix version (matches host_overview) — reads response.banner and
 * paints the .status-banner element.
 */

class CWidgetStatusBanner extends CWidget {

	static SEV = {
		'-2': { color: '#97AAB3', text: 'dark',  label: 'Not configured' },
		'-1': { color: '#59DB8F', text: 'light', label: 'OK' },
		'0':  { color: '#97AAB3', text: 'dark',  label: 'Not classified' },
		'1':  { color: '#7499FF', text: 'light', label: 'Information' },
		'2':  { color: '#FFC859', text: 'dark',  label: 'Warning' },
		'3':  { color: '#FFA059', text: 'dark',  label: 'Average' },
		'4':  { color: '#E97659', text: 'light', label: 'High' },
		'5':  { color: '#E45959', text: 'light', label: 'Disaster' }
	};

	setContents(response) {
		// Let the base class render the container structure first.
		super.setContents(response);
		this._paint(response.banner || {});
	}

	_paint(b) {
		const el = this._body.querySelector('.status-banner');
		if (!el) {
			return;
		}

		const configured = b.configured !== false;
		const sev       = String(configured ? (b.worst_severity ?? -1) : -2);
		const count     = parseInt(b.count, 10) || 0;
		const title     = b.title || '';
		const worstName = b.worst_name || '';
		const size      = parseInt(b.size, 10) || 0;
		const showCount = String(b.show_count) === '1';
		const showName  = String(b.show_name) === '1';
		const pulse     = String(b.pulse) === '1';

		const s = CWidgetStatusBanner.SEV[sev] || CWidgetStatusBanner.SEV['-1'];

		el.innerHTML = '';
		el.style.backgroundColor = s.color;
		el.classList.toggle('text-dark', s.text === 'dark');
		el.classList.toggle('text-light', s.text === 'light');
		el.classList.toggle('compact', size === 1);

		const dot = document.createElement('span');
		dot.className = 'sb-dot';

		const label = document.createElement('span');
		label.className = 'sb-label';

		const scope = document.createElement('span');
		scope.className = 'sb-scope';
		scope.textContent = title;

		const detail = document.createElement('span');
		detail.className = 'sb-detail';
		if (!configured) {
			detail.textContent = 'Select a host or host group';
		}
		else if (sev === '-1' || count === 0) {
			detail.textContent = 'All systems operational';
		}
		else if (showName && worstName !== '') {
			detail.textContent = worstName;
		}
		else {
			detail.textContent = s.label + ' severity';
		}

		label.appendChild(scope);
		label.appendChild(detail);
		el.appendChild(dot);
		el.appendChild(label);

		if (showCount && count > 0 && sev !== '-1') {
			const cnt = document.createElement('span');
			cnt.className = 'sb-count';
			const word = (count === 1) ? 'problem' : 'problems';
			cnt.innerHTML = count + ' <small>' + word + '</small>';
			el.appendChild(cnt);
		}

		const shouldPulse = pulse && count > 0 && (sev === '4' || sev === '5');
		el.classList.toggle('pulsing', shouldPulse);

	}
}
