import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import vm from 'node:vm'

const source = readFileSync(
    new URL(
        '../../resources/modules/live-poll/dist/widget.js',
        import.meta.url,
    ),
    'utf8',
)
const flush = () => new Promise((resolve) => setImmediate(resolve))

// Cached markup starts with the form and results hidden behind a neutral placeholder.
async function load(fetch) {
    const calls = []
    const form = { hidden: true, addEventListener() {} }
    const placeholder = { hidden: false, textContent: 'Loading the poll.' }
    const status = { textContent: '' }
    const results = { hidden: true }
    const rows = ['a', 'b'].map((id) => {
        const strong = { textContent: '' }
        return {
            dataset: { optionResult: id },
            querySelector: () => strong,
            strong,
        }
    })
    const root = {
        dataset: {
            bootstrapUrl: '/prepare',
            voteUrl: '/vote',
            resultsUrl: '/results',
            messageClosed: 'closed',
            messageNotOpen: 'not open yet',
            messageDuplicate: 'duplicate',
            messageLoadError: 'could not load',
        },
        querySelector: (selector) =>
            ({
                '[data-poll-form]': form,
                '[data-poll-placeholder]': placeholder,
                '[data-poll-status]': status,
                '[data-poll-results]': results,
            })[selector],
        querySelectorAll: () => rows,
    }
    vm.runInNewContext(source, {
        document: { querySelectorAll: () => [root], addEventListener() {} },
        fetch: async (url, options) => {
            calls.push(url)
            return fetch(url, options)
        },
        FormData: class {},
    })
    await flush()
    return { calls, form, placeholder, status, results, rows }
}
const json =
    (body, ok = true) =>
    async () => ({ ok, json: async () => body })

test('an open poll reads its state on load and shows the form', async () => {
    const widget = await load(
        json({ open: true, closed: false, has_voted: false, results: null }),
    )
    assert.deepEqual(widget.calls, ['/results'])
    assert.equal(widget.form.hidden, false)
    assert.equal(widget.placeholder.hidden, true)
    assert.equal(widget.results.hidden, true)
})
test('an open poll that always shows results shows the totals beside the form', async () => {
    const widget = await load(
        json({
            open: true,
            closed: false,
            has_voted: false,
            results: { a: 4, b: 1 },
        }),
    )
    assert.equal(widget.form.hidden, false)
    assert.equal(widget.results.hidden, false)
    assert.deepEqual(
        widget.rows.map((row) => row.strong.textContent),
        ['4', '1'],
    )
})
test('a poll that has not opened keeps the form hidden', async () => {
    const widget = await load(
        json({ open: false, closed: false, has_voted: false, results: null }),
    )
    assert.equal(widget.form.hidden, true)
    assert.equal(widget.placeholder.textContent, 'not open yet')
})
test('a closed poll shows the live totals instead of the form', async () => {
    const widget = await load(
        json({
            open: false,
            closed: true,
            has_voted: false,
            results: { a: 37, b: 2 },
        }),
    )
    assert.equal(widget.form.hidden, true)
    assert.equal(widget.placeholder.hidden, true)
    assert.equal(widget.status.textContent, 'closed')
    assert.equal(widget.results.hidden, false)
    assert.deepEqual(
        widget.rows.map((row) => row.strong.textContent),
        ['37', '2'],
    )
})
test('a browser that already voted sees totals without the form', async () => {
    const widget = await load(
        json({
            open: true,
            closed: false,
            has_voted: true,
            results: { a: 1, b: 0 },
        }),
    )
    assert.equal(widget.form.hidden, true)
    assert.equal(widget.status.textContent, 'duplicate')
    assert.equal(widget.results.hidden, false)
})
test('a failed state request keeps the form hidden and says so', async () => {
    const widget = await load(json({}, false))
    assert.equal(widget.form.hidden, true)
    assert.equal(widget.placeholder.textContent, 'could not load')
})
