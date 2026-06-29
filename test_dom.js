const jsdom = require("jsdom");
const { JSDOM } = jsdom;

const dom = new JSDOM(`
  <div data-target="100000" data-start="1" data-duration="2000">
    <div class="uib-counter">100+</div>
  </div>
`);
const document = dom.window.document;
const counterEl = document.querySelector('.uib-counter');

const getAttr = (attr) => {
  return counterEl.getAttribute(attr) || (counterEl.closest('[' + attr + ']')?.getAttribute(attr));
};

const targetAttr = getAttr('data-target');
let targetStr = (targetAttr || '').replace(/[^\d.-]/g, '');
const target = targetStr !== '' ? parseFloat(targetStr) : 100;

console.log("Target:", target);
console.log("Duration:", getAttr('data-duration'));
