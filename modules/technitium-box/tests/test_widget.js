const fs = require('fs');
const vm = require('vm');

class FakeClassList {
  constructor() { this.values = new Set(); }
  add(name) { this.values.add(name); }
  toggle(name, enabled) { enabled ? this.values.add(name) : this.values.delete(name); }
}
class FakeElement {
  constructor(selector = '') {
    this.selector = selector;
    this.children = [];
    this.classList = new FakeClassList();
    this.style = {};
    this.textContent = '';
    this.className = '';
    this.rect = {width: 320, height: 180};
  }
  set innerHTML(value) { if (value === '') this.children = []; }
  get innerHTML() { return ''; }
  appendChild(child) { this.children.push(child); return child; }
  querySelector(selector) { return selector === this.selector ? this : null; }
  getBoundingClientRect() { return this.rect; }
}
class CWidget {
  constructor() {
    this.box = new FakeElement('.technitium-box');
    this._body = {querySelector: (selector) => selector === '.technitium-box' ? this.box : null};
  }
  setContents() {}
}

const context = {CWidget, document: {createElement: () => new FakeElement()}, console};
vm.createContext(context);
const moduleRoot = process.env.MODULE_ROOT || (__dirname + '/technitium_box');
const source = fs.readFileSync(moduleRoot + '/assets/js/class.widget.js', 'utf8')
  + '\nglobalThis.CWidgetTechnitiumBox = CWidgetTechnitiumBox;';
vm.runInContext(source, context);
function expect(condition, message) { if (!condition) throw new Error(message); }
function allText(node) { return [node.textContent, ...node.children.flatMap(allText)].filter(Boolean); }

const widget = new context.CWidgetTechnitiumBox();
expect(widget.hasPadding() === false, 'widget should own its padding');
widget.setContents({box: {
  configured: true,
  title: 'DNS Resolver 01',
  count: 2,
  worst_severity: 4,
  stats: [
    {label: 'Queries', value: '1234', kind: 'num', missing: false},
    {label: 'SERVFAIL', value: '7', kind: 'sf', missing: false},
    {label: 'Recursive', value: null, kind: 'num', missing: true}
  ],
  version: '13.6.0',
  update_available: true,
  show_version: 1,
  show_update: 1,
  show_count: 1,
  pulse: 1
}});
expect(widget.box.style.backgroundColor === '#E97659', 'High state color mismatch');
expect(widget.box.classList.values.has('pulsing'), 'High state should pulse');
const rendered = allText(widget.box);
expect(rendered.includes('1.2k'), 'query value should be compact-formatted');
expect(rendered.includes('n/a'), 'missing item should render n/a');
expect(rendered.includes('v13.6.0'), 'version should render');
expect(rendered.includes('update available'), 'update flag should render');

widget.box.rect = {width: 160, height: 80};
widget.onResize();
expect(widget.box.classList.values.has('is-tiny'), 'small box should use tiny layout');

widget.setContents({box: {configured: false, count: 0, stats: []}});
expect(widget.box.style.backgroundColor === '#97AAB3', 'unconfigured state should be gray');
expect(allText(widget.box).includes('Select a host'), 'unconfigured hint missing');

console.log('Technitium Box JavaScript rendering checks passed');
