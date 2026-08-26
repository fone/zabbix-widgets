/*
 * Problem Box widget (client side).
 * Clean active-problems list: host sub-label + problem, severity bar, per-row link.
 */

class CWidgetProblemBox extends CWidget {

	static SEV_CLASS = {
		'0':'notclass', '1':'info', '2':'warning',
		'3':'average', '4':'high', '5':'disaster'
	};

	hasPadding() {
		return false;
	}

	setContents(response) {
		super.setContents(response);
		this._paint(response.pbox || {});
	}

	_eventUrl(hostid) {
		// Link to the Problems view filtered to this host (matches Host Overview).
		return 'zabbix.php?action=problem.view&hostids%5B%5D=' + encodeURIComponent(hostid);
	}

	_paint(data) {
		const box = this._body.querySelector('.pbox');
		if (!box) {
			return;
		}

		const configured = data.configured !== false;
		const rows = Array.isArray(data.rows) ? data.rows : [];
		const count = Number.parseInt(data.count, 10) || 0;
		const title = data.title || 'Problems';
		const showLinks = String(data.show_links) === '1';

		box.innerHTML = '';

		// header
		const head = document.createElement('div');
		head.className = 'pbox-head';
		const t = document.createElement('span');
		t.className = 'pbox-title';
		t.textContent = title;
		const c = document.createElement('span');
		c.className = 'pbox-count'
			+ (!configured ? ' unconfigured' : (count === 0 ? ' clean' : ''));
		c.textContent = !configured
			? 'not configured'
			: (count === 0 ? 'clear' : (count + (count === 1 ? ' problem' : ' problems')));
		head.appendChild(t);
		head.appendChild(c);
		box.appendChild(head);

		if (!configured) {
			box.appendChild(this._empty('Select a host or host group'));
			return;
		}
		if (rows.length === 0) {
			box.appendChild(this._empty('No active problems'));
			return;
		}

		const list = document.createElement('div');
		list.className = 'pbox-list';

		for (const r of rows) {
			const row = document.createElement('div');
			row.className = 'prow';

			const bar = document.createElement('div');
			bar.className = 'prow-bar s-' + (CWidgetProblemBox.SEV_CLASS[String(r.severity)] || 'notclass');
			row.appendChild(bar);

			const body = document.createElement('div');
			body.className = 'prow-body';
			const h = document.createElement('div');
			h.className = 'prow-host';
			h.textContent = r.host || '';
			const p = document.createElement('div');
			p.className = 'prow-prob';
			if (showLinks && r.hostid) {
				const a = document.createElement('a');
				a.href = this._eventUrl(r.hostid);
				a.textContent = r.problem || '';
				p.appendChild(a);
			}
			else {
				p.textContent = r.problem || '';
			}
			body.appendChild(h);
			body.appendChild(p);
			row.appendChild(body);

			if (showLinks && r.hostid) {
				const link = document.createElement('a');
				link.className = 'prow-link';
				link.href = this._eventUrl(r.hostid);
				link.title = 'Open problem';
				link.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>';
				row.appendChild(link);
			}

			list.appendChild(row);
		}
		box.appendChild(list);
	}

	_empty(text) {
		const e = document.createElement('div');
		e.className = 'pbox-empty';
		e.textContent = text;
		return e;
	}
}
