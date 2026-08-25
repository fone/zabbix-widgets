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
    this.className = '';
    this.rect = {width: 320, height: 180};
  }
  set innerHTML(value) { if (value === '') this.children = []; }
  get innerHTML() { return ''; }
  appendChild(child) { this.children.push(child); }
  querySelector(selector) { return selector === '.status-box' ? this : null; }
  getBoundingClientRect() { return this.rect; }
}
class CWidget {
  constructor() { this._body = new FakeElement(); }
  setContents() {}
}

const context = {CWidget, document: {createElement: () => new FakeElement()}, console};
vm.createContext(context);
const moduleRoot = process.env.MODULE_ROOT || (__dirname + '/status_box');
const source = fs.readFileSync(moduleRoot + '/assets/js/class.widget.js', 'utf8')
  + '\nglobalThis.CWidgetStatusBox = CWidgetStatusBox;';
vm.runInContext(source, context);
function expect(condition, message) { if (!condition) throw new Error(message); }

const widget = new context.CWidgetStatusBox();
expect(widget.hasPadding() === false, 'Status Box should own its padding like Honeycomb');
widget.setContents({box: {
  configured: true,
  title: 'DNS Servers',
  count: 3,
  worst_severity: 4,
  worst_name: 'Critical vulnerabilities detected',
  show_count: 1,
  show_name: 1,
  pulse: 1
}});
expect(widget._body.style.backgroundColor === '#E97659', 'High state color mismatch');
expect(widget._body.classList.values.has('pulsing'), 'High state should pulse');
expect(!widget._body.classList.values.has('is-compact'), 'large box should not be compact');
expect(widget._body.children.length === 3, 'box should render header, scope, and detail');

widget._body.rect = {width: 220, height: 120};
widget.onResize();
expect(widget._body.classList.values.has('is-compact'), 'small box should be compact');
expect(!widget._body.classList.values.has('is-tiny'), 'small box should not be tiny');

widget._body.rect = {width: 160, height: 80};
widget.onResize();
expect(widget._body.classList.values.has('is-tiny'), 'very small box should be tiny');

widget.setContents({box: {configured: true, title: 'DNS Servers', count: 0, worst_severity: -1, show_count: 1}});
expect(widget._body.style.backgroundColor === '#59DB8F', 'operational state should be green');
expect(!widget._body.classList.values.has('pulsing'), 'operational state must not pulse');

widget.setContents({box: {configured: false, count: 0, worst_severity: -1}});
expect(widget._body.style.backgroundColor === '#97AAB3', 'unconfigured state should be gray');

console.log('Status Box JavaScript rendering checks passed');
