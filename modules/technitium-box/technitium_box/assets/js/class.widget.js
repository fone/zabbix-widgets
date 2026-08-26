/*
 * Technitium Box widget (client side).
 *
 * Responsive per-host tile on the status_box skeleton. Color = worst active
 * problem severity; stats = toggled Technitium items resolved by key on the
 * selected host (requires the companion Technitium template).
 */

class CWidgetTechnitiumBox extends CWidget {

	static SEVERITIES = {
		'-2': { color: '#97AAB3', text: 'dark',  label: 'Not configured' },
		'-1': { color: '#59DB8F', text: 'light', label: 'Operational' },
		'0':  { color: '#97AAB3', text: 'dark',  label: 'Not classified' },
		'1':  { color: '#7499FF', text: 'light', label: 'Information' },
		'2':  { color: '#FFC859', text: 'dark',  label: 'Warning' },
		'3':  { color: '#FFA059', text: 'dark',  label: 'Average' },
		'4':  { color: '#E97659', text: 'light', label: 'High' },
		'5':  { color: '#E45959', text: 'light', label: 'Disaster' }
	};

	onResize() {
		this._syncLayout();
	}

	hasPadding() {
		return false;
	}

	setContents(response) {
		super.setContents(response);
		this._paint(response.box || {});
	}

	_fmt(value) {
		const n = Number(value);
		if (!Number.isFinite(n)) {
			return (value === undefined || value === null || value === '') ? '—' : String(value);
		}
		if (Math.abs(n) >= 1000) {
			return (n / 1000).toFixed(n % 1000 === 0 ? 0 : 1) + 'k';
		}
		return String(n);
	}

	_paint(data) {
		const box = this._body.querySelector('.technitium-box');
		if (!box) {
			return;
		}

		const configured = data.configured !== false;
		const severity = String(configured ? (data.worst_severity ?? -1) : -2);
		const state = CWidgetTechnitiumBox.SEVERITIES[severity] || CWidgetTechnitiumBox.SEVERITIES['-1'];
		const count = Number.parseInt(data.count, 10) || 0;
		const title = data.title || (configured ? 'Technitium' : 'Not configured');
		const stats = Array.isArray(data.stats) ? data.stats : [];
		const showCount = String(data.show_count) === '1';
		const pulse = String(data.pulse) === '1';

		box.innerHTML = '';
		box.style.backgroundColor = state.color;
		box.classList.toggle('text-dark', state.text === 'dark');
		box.classList.toggle('text-light', state.text === 'light');

		// header
		const header = document.createElement('div');
		header.className = 'tb-header';
		const st = document.createElement('div');
		st.className = 'tb-state';
		const dot = document.createElement('span');
		dot.className = 'tb-dot';
		const stl = document.createElement('span');
		stl.className = 'tb-state-label';
		stl.textContent = state.label;
		st.appendChild(dot);
		st.appendChild(stl);
		header.appendChild(st);

		if (configured && showCount && count > 0) {
			const cnt = document.createElement('div');
			cnt.className = 'tb-count';
			const v = document.createElement('strong');
			v.textContent = String(count);
			const l = document.createElement('small');
			l.textContent = count === 1 ? 'problem' : 'problems';
			cnt.appendChild(v);
			cnt.appendChild(l);
			header.appendChild(cnt);
		}
		box.appendChild(header);

		// title
		const scope = document.createElement('div');
		scope.className = 'tb-scope';
		scope.textContent = title;
		box.appendChild(scope);

		// stats
		const body = document.createElement('div');
		body.className = 'tb-stats';

		if (!configured) {
			body.appendChild(this._hint('Select a host'));
		}
		else if (stats.length === 0) {
			body.appendChild(this._hint('No stats selected'));
		}
		else {
			const first = stats[0];
			const hl = document.createElement('div');
			hl.className = 'tb-headline';
			const hv = document.createElement('span');
			hv.className = 'tb-hv';
			hv.textContent = first.missing ? 'n/a' : this._fmt(first.value);
			if (first.missing) {
				hv.classList.add('tb-missing');
			}
			const hlbl = document.createElement('span');
			hlbl.className = 'tb-hl';
			hlbl.textContent = first.label || '';
			hl.appendChild(hv);
			hl.appendChild(hlbl);
			body.appendChild(hl);

			for (const s of stats.slice(1)) {
				const row = document.createElement('div');
				row.className = 'tb-row';
				const rl = document.createElement('span');
				rl.className = 'tb-rl';
				rl.textContent = s.label || '';
				const rv = document.createElement('span');
				rv.className = 'tb-rv';
				if (s.missing) {
					rv.textContent = 'n/a';
					rv.classList.add('tb-missing');
				}
				else {
					rv.textContent = this._fmt(s.value);
					// SERVFAIL colouring: green at 0, amber above
					if (s.kind === 'sf') {
						rv.classList.add((Number(s.value) || 0) === 0 ? 'tb-sf-ok' : 'tb-sf-warn');
					}
				}
				row.appendChild(rl);
				row.appendChild(rv);
				body.appendChild(row);
			}
		}
		box.appendChild(body);

		// version / update footer
		const showVersion = String(data.show_version) === '1';
		const showUpdate = String(data.show_update) === '1';
		if (configured && (showVersion || showUpdate)) {
			const foot = document.createElement('div');
			foot.className = 'tb-foot';

			if (showVersion) {
				const ver = document.createElement('span');
				ver.className = 'tb-ver';
				ver.textContent = data.version ? ('v' + data.version) : 'version n/a';
				if (!data.version) {
					ver.classList.add('tb-missing');
				}
				foot.appendChild(ver);
			}

			if (showUpdate && data.update_available === true) {
				const upd = document.createElement('span');
				upd.className = 'tb-update';
				upd.textContent = 'update available';
				foot.appendChild(upd);
			}

			box.appendChild(foot);
		}

		const shouldPulse = pulse && count > 0 && (severity === '4' || severity === '5');
		box.classList.toggle('pulsing', shouldPulse);

		this._syncLayout();
	}

	_hint(text) {
		const h = document.createElement('div');
		h.className = 'tb-hint';
		h.textContent = text;
		return h;
	}

	_syncLayout() {
		const box = this._body?.querySelector('.technitium-box');
		if (!box || typeof box.getBoundingClientRect !== 'function') {
			return;
		}
		const { width, height } = box.getBoundingClientRect();
		box.classList.toggle('is-compact', width < 260 || height < 150);
		box.classList.toggle('is-tiny', width < 180 || height < 95);
	}
}
