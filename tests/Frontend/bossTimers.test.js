import assert from 'node:assert/strict';
import test from 'node:test';
import moment from 'moment';
import { calculateBossTimers } from '../../resources/js/Pages/Timer/bossTimers.js';

const now = moment.utc('2026-01-10T12:00:00Z');
const boss = (time_to_death) => ({ time_to_death, respawn: '02:00:00' });

test('a fresh respawn stays visible through the five-minute window', () => {
    const [active] = calculateBossTimers([boss('2026-01-10T09:55:00Z')], now);
    assert.equal(active.status, 'Respawn');
    assert.equal(active.cd, 0);
    assert.equal(active.timeLeft, '00:00:00');

    const [next] = calculateBossTimers([boss('2026-01-10T09:54:59Z')], now);
    assert.equal(next.status, 'lifeless');
    assert.equal(next.cd, 1);
    assert.equal(next.timeLeft, '01:54:59');
});

test('timers sort by the expected respawn and leave lost timers at the end', () => {
    const timers = calculateBossTimers([
        boss('2026-01-09T12:00:00Z'),
        boss('2026-01-10T11:00:00Z'),
        boss('2026-01-10T10:01:00Z'),
        boss('2026-01-10T09:59:00Z'),
    ], now);

    assert.deepEqual(timers.map(({ timeLeft }) => timeLeft), ['00:00:00', '00:01:00', '01:00:00', 'Lost']);
    assert.equal(timers.at(-1).cd, 5);
});
