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
    this.href = '';
    this.title = '';
  }
  set innerHTML(value) { this._innerHTML = value; if (value === '') this.children = []; }
  get innerHTML() { return this._innerHTML || ''; }
  appendChild(child) { this.children.push(child); return child; }
  querySelector(selector) { return selector === this.selector ? this : null; }
}
class CWidget {
  constructor() {
    this.box = new FakeElement('.pbox');
    this._body = {querySelector: (selector) => selector === '.pbox' ? this.box : null};
  }
  setContents() {}
}

const context = {CWidget, document: {createElement: () => new FakeElement()}, console, encodeURIComponent};
vm.createContext(context);
const moduleRoot = process.env.MODULE_ROOT || (__dirname + '/problem_box');
const source = fs.readFileSync(moduleRoot + '/assets/js/class.widget.js', 'utf8')
  + '\nglobalThis.CWidgetProblemBox = CWidgetProblemBox;';
vm.runInContext(source, context);
function expect(condition, message) { if (!condition) throw new Error(message); }
function walk(node) { return [node, ...node.children.flatMap(walk)]; }

const widget = new context.CWidgetProblemBox();
expect(widget.hasPadding() === false, 'widget should own its padding');
widget.setContents({pbox: {
  configured: true,
  title: 'Core Services',
  count: 2,
  show_links: 1,
  rows: [
    {host: 'DNS Resolver 01', hostid: '42', problem: '<script>alert(1)</script>', severity: 5},
    {host: 'Gateway 01', hostid: '41', problem: 'Packet loss', severity: 2}
  ]
}});
const nodes = walk(widget.box);
expect(nodes.some((n) => n.textContent === '2 problems'), 'count badge mismatch');
expect(nodes.some((n) => n.textContent === '<script>alert(1)</script>'), 'problem text should render literally');
expect(nodes.some((n) => n.href === 'zabbix.php?action=problem.view&hostids%5B%5D=42'), 'filtered Problems link mismatch');
expect(nodes.some((n) => n.className.includes('s-disaster')), 'disaster severity bar missing');

widget.setContents({pbox: {configured: false, title: 'Problems', count: 0, rows: []}});
const unconfigured = walk(widget.box);
expect(unconfigured.some((n) => n.textContent === 'not configured'), 'unconfigured badge must not say clear');
expect(unconfigured.some((n) => n.textContent === 'Select a host or host group'), 'unconfigured hint missing');

widget.setContents({pbox: {configured: true, title: 'Core Services', count: 0, rows: []}});
expect(walk(widget.box).some((n) => n.textContent === 'No active problems'), 'clear-state text missing');

console.log('Problem Box JavaScript rendering checks passed');
