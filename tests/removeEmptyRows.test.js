// Plain-Node self-check for removeEmptyRows() in src/resources/EasyLayoutField.js.
// Run: node tests/removeEmptyRows.test.js
const assert = require('assert');
const { removeEmptyRows } = require('../src/resources/EasyLayoutField.js');

function makeGrid(ys) {
  const nodes = ys.map((y, i) => ({ el: `el${i}`, y }));
  return {
    engine: { nodes },
    // Mirrors GridStack's real update(): mutates the node in place.
    update(el, { y }) {
      nodes.find((n) => n.el === el).y = y;
    },
  };
}

// Gap in the middle (row 2 empty) gets closed, rows renumber to 0,1,2.
{
  const grid = makeGrid([0, 1, 3, 3]);
  const shifted = removeEmptyRows(grid);
  assert.deepStrictEqual(grid.engine.nodes.map((n) => n.y), [0, 1, 2, 2]);
  assert.strictEqual(shifted.length, 2);
}

// No gaps: nothing moves, nothing reported as shifted.
{
  const grid = makeGrid([0, 1, 1, 2]);
  const shifted = removeEmptyRows(grid);
  assert.deepStrictEqual(grid.engine.nodes.map((n) => n.y), [0, 1, 1, 2]);
  assert.strictEqual(shifted.length, 0);
}

// Gap at the very start (dragging row 0's only block elsewhere).
{
  const grid = makeGrid([2, 3]);
  removeEmptyRows(grid);
  assert.deepStrictEqual(grid.engine.nodes.map((n) => n.y), [0, 1]);
}

console.log('removeEmptyRows: ok');
