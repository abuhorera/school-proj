/**
 * Tests for the Collect Fees lump-sum allocator (public/js/collect-fees.js).
 *
 * The page script is a plain browser script, not a module, so it is evaluated in a VM
 * with the few globals it touches at load time stubbed out. The functions under test are
 * then called for real — this is the shipped code, not a copy of it.
 *
 * Run: npm run test:js      (or: node --test tests/js/)
 *
 * Covers FEES/COLLECT P0-1 (fines billed on top of the lump sum) and P0-2 ("oldest
 * first" that was really DOM order).
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createContext, runInContext } from 'node:vm';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const source = readFileSync(join(root, 'public', 'js', 'collect-fees.js'), 'utf8');

/** Loads the page script with just enough of a browser around it to evaluate. */
function load(waterfall = 'fee_first') {
    const noop = () => {};
    const sandbox = {
        COLLECT: { upiVpa: '', upiName: '', waterfall },
        document: {
            getElementById: () => null,
            querySelectorAll: () => [],
            querySelector: () => null,
            addEventListener: noop,
        },
        window: { addEventListener: noop, innerHeight: 800 },
        navigator: {},
        $: () => ({ modal: noop }),
        console,
    };
    sandbox.window.COLLECT = sandbox.COLLECT;
    const context = createContext(sandbox);
    runInContext(source, context);
    return context;
}

/** A stand-in for one fee-item checkbox, carrying only the data attributes the allocator reads. */
function head({ id, fee, fine = 0, due = null }) {
    const attrs = {
        'data-item-id': String(id),
        'data-due-amount': String(fee),
        'data-fine': String(fine),
        'data-due-date': due,
    };
    return { getAttribute: (name) => attrs[name] ?? null, checked: false };
}

function order(ctx, heads) {
    return [...heads].sort(ctx.fifoOrder).map((h) => h.getAttribute('data-item-id'));
}

/**
 * One planned line, rebuilt in this context. Objects returned from the VM carry the
 * sandbox's own Object prototype, which deepStrictEqual rightly refuses to match.
 */
function line(plan, id) {
    const l = plan[id];
    return l === undefined ? undefined : { amount: l.amount, fine: l.fine };
}

// ------------------------------------------------------------------ ordering

test('heads are ordered by due date, not by the order they appear in the page', () => {
    const ctx = load();
    // As the page renders them: grouped by fee group, so a newer head can come first.
    const heads = [
        head({ id: 10, fee: 1000, due: '2026-09-01' }),   // Transport, rendered first
        head({ id: 11, fee: 1000, due: '2026-04-01' }),   // Tuition, rendered second
        head({ id: 12, fee: 1000, due: '2026-06-01' }),
    ];
    assert.deepEqual(order(ctx, heads), ['11', '12', '10']);
});

test('heads with the same due date fall back to fee item id', () => {
    const ctx = load();
    const heads = [
        head({ id: 30, fee: 100, due: '2026-04-01' }),
        head({ id: 20, fee: 100, due: '2026-04-01' }),
    ];
    assert.deepEqual(order(ctx, heads), ['20', '30']);
});

test('heads with no due date sort last', () => {
    const ctx = load();
    const heads = [
        head({ id: 1, fee: 100, due: '9999-12-31' }),   // what the blade renders for "no due date"
        head({ id: 2, fee: 100, due: '2026-04-01' }),
    ];
    assert.deepEqual(order(ctx, heads), ['2', '1']);
});

// ---------------------------------------------------------------- allocation

test('a lump sum covers fee AND fine, never more than was handed over', () => {
    const ctx = load();
    const heads = [
        head({ id: 1, fee: 1000, fine: 200, due: '2026-04-01' }),
        head({ id: 2, fee: 1000, fine: 300, due: '2026-05-01' }),
    ];
    // ₹1,500 against ₹2,000 of fees + ₹500 of fines.
    const { plan, left } = ctx.planLumpSum([...heads].sort(ctx.fifoOrder), 150000);

    const total = Object.values(plan).reduce((s, l) => s + l.amount + l.fine, 0);
    assert.equal(total, 150000, 'the plan must total exactly the lump sum');
    assert.equal(left, 0);
    // fee_first: head 1's fee, then head 1's fine, then what is left of head 2's fee.
    assert.deepEqual(line(plan, '1'), { amount: 100000, fine: 20000 });
    assert.deepEqual(line(plan, '2'), { amount: 30000, fine: 0 });
});

test('heads the lump sum does not reach get no line at all', () => {
    const ctx = load();
    const heads = [
        head({ id: 1, fee: 1000, fine: 0, due: '2026-04-01' }),
        head({ id: 2, fee: 1000, fine: 0, due: '2026-05-01' }),
        head({ id: 3, fee: 1000, fine: 0, due: '2026-06-01' }),
    ];
    const { plan } = ctx.planLumpSum([...heads].sort(ctx.fifoOrder), 100000);

    assert.deepEqual(Object.keys(plan), ['1']);
    assert.equal(plan['3'], undefined, 'an unreached head must not be billed');
});

test('fine_first clears the fine before the fee', () => {
    const ctx = load('fine_first');
    const heads = [head({ id: 1, fee: 1000, fine: 200, due: '2026-04-01' })];
    const { plan } = ctx.planLumpSum(heads, 50000);   // ₹500

    assert.deepEqual(line(plan, '1'), { amount: 30000, fine: 20000 });
});

test('fee_first clears the fee before the fine, so the daily fine stops accruing', () => {
    const ctx = load('fee_first');
    const heads = [head({ id: 1, fee: 1000, fine: 200, due: '2026-04-01' })];
    const { plan } = ctx.planLumpSum(heads, 50000);   // ₹500

    assert.deepEqual(line(plan, '1'), { amount: 50000, fine: 0 });
});

test('the excess over everything owed is reported, not silently billed', () => {
    const ctx = load();
    const heads = [head({ id: 1, fee: 1000, fine: 100, due: '2026-04-01' })];
    const { plan, left } = ctx.planLumpSum(heads, 150000);   // ₹1,500 against ₹1,100

    assert.deepEqual(line(plan, '1'), { amount: 100000, fine: 10000 });
    assert.equal(left, 40000, '₹400 is left over and must be offered as change or credit');
});

test('paise do not drift across many heads', () => {
    const ctx = load();
    const heads = Array.from({ length: 7 }, (_, i) =>
        head({ id: i + 1, fee: 333.33, fine: 0.07, due: `2026-0${i + 1}-01` })
    );
    const lump = 7 * (33333 + 7);   // every head paid in full, in paise
    const { plan, left } = ctx.planLumpSum([...heads].sort(ctx.fifoOrder), lump);

    const total = Object.values(plan).reduce((s, l) => s + l.amount + l.fine, 0);
    assert.equal(total, lump);
    assert.equal(left, 0);
});

// --------------------------------------------------------------------- money

test('money helpers round to paise and format one way', () => {
    const ctx = load();
    assert.equal(ctx.paise('1234.56'), 123456);
    assert.equal(ctx.paise('0.005'), 1, 'half a paisa rounds up, as PHP round() does');
    assert.equal(ctx.paise(''), 0);
    assert.equal(ctx.paise('abc'), 0);
    assert.equal(ctx.money(123456), '₹1234.56');
    assert.equal(ctx.rupees(100), '1.00');
});
