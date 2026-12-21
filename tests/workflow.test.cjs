const { test } = require("node:test");
const assert = require("node:assert/strict");
const { validateSession, totalMinutes } = require("../Examples/workflow.js");
const { existing, cases } = require("../Examples/fixtures.json");

for (const sample of cases) {
  test(sample.name, () => {
    const entry = {
      day: sample.day || existing.day, lesson: "css-basics",
      start: sample.start, end: sample.end, note: ""
    };
    const issue = validateSession(entry, [existing]);
    assert.equal(issue === "", sample.valid);
    if (sample.valid) {
      const sameDay = [existing, entry].filter(item => item.day === entry.day);
      assert.equal(totalMinutes(sameDay), sample.total);
    }
  });
}

test("Nhật ký trống", () => assert.equal(totalMinutes([]), 0));
