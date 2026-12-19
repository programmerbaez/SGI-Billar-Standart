import assert from 'node:assert/strict';
import { test } from 'node:test';
import { normalizeOtp, distributeOtp, remainingSeconds } from '../../resources/js/password-recovery.js';

const blank = () => Array(6).fill('');

test('normalizes uppercase and separators without accepting ambiguous characters', () => {
    assert.equal(normalizeOtp('k7-m4 x9'), 'K7M4X9');
    for (const input of ['0', 'O', '1', 'I', '!', 'A234567', '', 'ß2']) {
        assert.equal(normalizeOtp(input), null);
    }
});

test('complete paste from every cell replaces all six values', () => {
    for (let index = 0; index < 6; index++) {
        const result = distributeOtp(blank(), 'K7M4X9', index);
        assert.deepEqual(result.values, ['K', '7', 'M', '4', 'X', '9']);
        assert.equal(result.complete, true);
        assert.equal(result.next, 5);
    }
});

test('partial paste starts at the selected cell and advances focus', () => {
    const result = distributeOtp(['K', '7', '', '', '', ''], 'm4', 2);
    assert.deepEqual(result.values, ['K', '7', 'M', '4', '', '']);
    assert.equal(result.next, 4);
    assert.equal(result.complete, false);
});

test('oversized partial paste does not overwrite other fields', () => {
    assert.equal(distributeOtp(blank(), 'M4X', 4), null);
    assert.equal(distributeOtp(blank(), 'O5', 0), null);
});

test('typing the sixth valid character marks the form complete', () => {
    assert.equal(distributeOtp(['K','7','M','4','X',''], '9', 5).complete, true);
});

test('expiry is based on elapsed time, never a restarted countdown', () => {
    assert.equal(remainingSeconds(1600, 1000, 0), 600);
    assert.equal(remainingSeconds(1600, 1000, 420000), 180);
    assert.equal(remainingSeconds(1600, 1000, 600001), 0);
    assert.equal(remainingSeconds(1600, 1510, 0), 90);
});
