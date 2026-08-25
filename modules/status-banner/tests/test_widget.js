const fs = require('fs');
const vm = require('vm');

class FakeClassList {
  constructor() { this.values = new Set(); }
  toggle(name, enabled) { enabled ? this.values.add(name) : this.values.delete(name); }
}

class FakeElement {
  constructor() {
    this.children = [];
    this.classList = new FakeClassList();
    this.style = {};
    this.textContent = '';
    this.innerHTML = '';
    this.className = '';
  }
  appendChild(child) { this.children.push(child); }
  querySelector(selector) { return selector === '.status-banner' ? this : null; }
}

class CWidget {
  constructor() { this._body = new FakeElement(); }
  setContents() {}
}

const context = {
  CWidget,
  document: { createElement: () => new FakeElement() },
  console
};
vm.createContext(context);
const moduleRoot = process.env.MODULE_ROOT || (__dirname + '/status_banner');
const source = fs.readFileSync(moduleRoot + '/assets/js/class.widget.js', 'utf8')
  + '\nglobalThis.CWidgetStatusBanner = CWidgetStatusBanner;';
vm.runInContext(source, context);

function expect(condition, message) {
  if (!condition) throw new Error(message);
}

const widget = new context.CWidgetStatusBanner();
widget.setContents({banner: {
  configured: true,
  title: 'Router 01',
  count: 2,
  worst_severity: 4,
  worst_name: 'Host unreachable',
  show_count: 1,
  show_name: 1,
  pulse: 1
}});
expect(widget._body.style.backgroundColor === '#E97659', 'High status did not paint red-orange');
expect(widget._body.classList.values.has('pulsing'), 'High status did not pulse');
expect(widget._body.children.some((child) => child.className === 'sb-count'), 'problem count was not rendered');

widget.setContents({banner: {configured: true, title: 'Router 01', count: 0, worst_severity: -1}});
expect(widget._body.style.backgroundColor === '#59DB8F', 'OK status did not paint green');

widget.setContents({banner: {configured: false, title: '', count: 0, worst_severity: -1}});
expect(widget._body.style.backgroundColor === '#97AAB3', 'unconfigured status should be gray, not green');

console.log('JavaScript rendering checks passed');
